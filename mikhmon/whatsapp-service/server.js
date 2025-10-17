const express = require('express');
const cors = require('cors');
const { Client, LocalAuth } = require('whatsapp-web.js');
const qrcode = require('qrcode-terminal');
const fs = require('fs');
const path = require('path');

const app = express();
const PORT = 3000;

// Middleware
app.use(cors());
app.use(express.json());

// File paths for logging
const LOG_DIR = path.join(__dirname, '../billing/data');
const MESSAGES_LOG = path.join(LOG_DIR, 'whatsapp_messages.json');

// Ensure log directory exists
if (!fs.existsSync(LOG_DIR)) {
    fs.mkdirSync(LOG_DIR, { recursive: true });
}

// WhatsApp Client Setup
const client = new Client({
    authStrategy: new LocalAuth({
        dataPath: './wwebjs_auth'
    }),
    authStrategy: new LocalAuth({
        dataPath: './wwebjs_auth'
    }),
    puppeteer: {
        headless: true,
        args: [
            '--no-sandbox',
            '--disable-setuid-sandbox',
            '--disable-dev-shm-usage',
            '--disable-accelerated-2d-canvas',
            '--no-first-run',
            '--no-zygote',
            '--single-process',
            '--disable-gpu'
        ]
    }
});

let isWhatsAppReady = false;

// WhatsApp Events
client.on('qr', (qr) => {
    console.log('🔗 Scan QR Code with WhatsApp:');
    qrcode.generate(qr, { small: true });
});

client.on('ready', () => {
    console.log('✅ WhatsApp Client is ready!');
    isWhatsAppReady = true;
});

client.on('authenticated', () => {
    console.log('✅ WhatsApp authenticated successfully');
});

client.on('auth_failure', (msg) => {
    console.error('❌ WhatsApp authentication failed:', msg);
});

client.on('disconnected', (reason) => {
    console.log('❌ WhatsApp disconnected:', reason);
    isWhatsAppReady = false;
});

// API Routes

// Health check
app.get('/health', (req, res) => {
    res.json({
        status: 'running',
        whatsapp_ready: isWhatsAppReady,
        timestamp: new Date().toISOString()
    });
});

// Send single message
app.post('/send-message', async (req, res) => {
    try {
        const { phone, message, customer_id = null } = req.body;

        if (!phone || !message) {
            return res.status(400).json({
                success: false,
                error: 'Phone and message are required'
            });
        }

        if (!isWhatsAppReady) {
            return res.status(503).json({
                success: false,
                error: 'WhatsApp service not ready'
            });
        }

        // Format phone number
        const formattedPhone = phone.replace(/[^0-9]/g, '');
        const chatId = formattedPhone + '@c.us';

        // Send message
        const sentMessage = await client.sendMessage(chatId, message);

        // Log to file
        logMessage(customer_id, phone, message, 'notification', 'sent');

        res.json({
            success: true,
            message_id: sentMessage.id._serialized,
            phone: formattedPhone,
            timestamp: new Date().toISOString()
        });

    } catch (error) {
        console.error('Error sending message:', error);
        
        // Log failed message
        logMessage(req.body.customer_id || null, req.body.phone, req.body.message, 'notification', 'failed');

        res.status(500).json({
            success: false,
            error: error.message
        });
    }
});

// Send bulk messages
app.post('/send-bulk', async (req, res) => {
    try {
        const { messages } = req.body;

        if (!messages || !Array.isArray(messages)) {
            return res.status(400).json({
                success: false,
                error: 'Messages array is required'
            });
        }

        if (!isWhatsAppReady) {
            return res.status(503).json({
                success: false,
                error: 'WhatsApp service not ready'
            });
        }

        const results = [];

        for (const msg of messages) {
            try {
                const { phone, message, customer_id = null } = msg;
                const formattedPhone = phone.replace(/[^0-9]/g, '');
                const chatId = formattedPhone + '@c.us';

                const sentMessage = await client.sendMessage(chatId, message);
                
                logMessage(customer_id, phone, message, 'notification', 'sent');

                results.push({
                    phone: formattedPhone,
                    success: true,
                    message_id: sentMessage.id._serialized
                });

                // Delay between messages to avoid spam detection
                await new Promise(resolve => setTimeout(resolve, 2000));

            } catch (error) {
                logMessage(msg.customer_id || null, msg.phone, msg.message, 'notification', 'failed');
                
                results.push({
                    phone: msg.phone,
                    success: false,
                    error: error.message
                });
            }
        }

        res.json({
            success: true,
            total_messages: messages.length,
            results: results
        });

    } catch (error) {
        console.error('Error sending bulk messages:', error);
        res.status(500).json({
            success: false,
            error: error.message
        });
    }
});

// Get message logs
app.get('/logs', (req, res) => {
    try {
        if (fs.existsSync(MESSAGES_LOG)) {
            const logs = JSON.parse(fs.readFileSync(MESSAGES_LOG, 'utf8'));
            res.json({
                success: true,
                logs: logs.slice(-100) // Return last 100 messages
            });
        } else {
            res.json({
                success: true,
                logs: []
            });
        }
    } catch (error) {
        console.error('Error fetching logs:', error);
        res.status(500).json({
            success: false,
            error: error.message
        });
    }
});

// Helper function to log messages to file
function logMessage(customer_id, phone, message, type, status) {
    try {
        let logs = [];
        if (fs.existsSync(MESSAGES_LOG)) {
            logs = JSON.parse(fs.readFileSync(MESSAGES_LOG, 'utf8'));
        }
        
        const logEntry = {
            id: Date.now() + Math.random(),
            customer_id: customer_id,
            phone: phone,
            message: message,
            type: type,
            status: status,
            sent_at: new Date().toISOString(),
            created_at: new Date().toISOString()
        };
        
        logs.push(logEntry);
        
        // Keep only last 1000 messages to prevent file from getting too large
        if (logs.length > 1000) {
            logs = logs.slice(-1000);
        }
        
        fs.writeFileSync(MESSAGES_LOG, JSON.stringify(logs, null, 2));
    } catch (error) {
        console.error('Error logging message:', error);
    }
}

// Start server
app.listen(PORT, () => {
    console.log(`🚀 WhatsApp service running on http://localhost:${PORT}`);
    console.log('📱 Initializing WhatsApp client...');
});

// Initialize WhatsApp client
client.initialize();

// Graceful shutdown
process.on('SIGINT', async () => {
    console.log('🛑 Shutting down WhatsApp service...');
    await client.destroy();
    process.exit(0);
});