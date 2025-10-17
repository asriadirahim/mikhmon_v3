const packageJson = require('./package.json');

console.log('🔍 Testing Node.js Environment...');
console.log(`Node.js version: ${process.version}`);
console.log(`Package: ${packageJson.name} v${packageJson.version}`);

// Test basic dependencies
try {
    const express = require('express');
    console.log('✅ Express.js loaded successfully');
} catch (error) {
    console.log('❌ Express.js not found - run npm install');
}

try {
    const mysql = require('mysql2/promise');
    console.log('✅ MySQL2 loaded successfully');
} catch (error) {
    console.log('❌ MySQL2 not found - run npm install');
}

try {
    const cors = require('cors');
    console.log('✅ CORS loaded successfully');
} catch (error) {
    console.log('❌ CORS not found - run npm install');
}

try {
    const qrcode = require('qrcode-terminal');
    console.log('✅ QRCode Terminal loaded successfully');
} catch (error) {
    console.log('❌ QRCode Terminal not found - run npm install');
}

try {
    const { Client } = require('whatsapp-web.js');
    console.log('✅ WhatsApp Web.js loaded successfully');
} catch (error) {
    console.log('❌ WhatsApp Web.js not found - run npm install');
}

console.log('\n🚀 Environment check complete!');
console.log('If all dependencies show ✅, you can run: node server.js');
console.log('If any show ❌, run: npm install');