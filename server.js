const express = require('express');
const bodyParser = require('body-parser');
const Razorpay = require('razorpay');
const crypto = require('crypto');
const cors = require('cors');
const fs = require("fs");
const path = require("path");
const PDFDocument = require("pdfkit");
const axios = require('axios'); // Switched to axios for API calls
const mysql = require('mysql2'); // MySQL2 for better promise handling
require('dotenv').config();

const app = express();
app.use(express.json());
app.use("/invoices", express.static("invoices"));
const port = 3000;

// Allow all origins (for testing)
app.use(cors({
    origin: '*',
    methods: ['GET', 'POST'],
    allowedHeaders: ['Content-Type']
}));

app.use(bodyParser.json());
app.use(bodyParser.urlencoded({ extended: true }));

// Razorpay credentials
const razorpayInstance = new Razorpay({
    key_id: process.env.RAZORPAY_KEY_ID,
    key_secret: process.env.RAZORPAY_KEY_SECRET
});

// Set up MySQL connection
const db = mysql.createConnection({
    host: 'localhost',
    user: 'root',
    password: process.env.MYSQL_PASSWORD, // Use env variable
    database: 'login' // Your database name
});

// Test MySQL connection
db.connect((err) => {
    if (err) {
        console.error("Error connecting to the database:", err);
        return;
    }
    console.log("Connected to MySQL Database.");
});

// Create Razorpay order
app.post('/create-order', async (req, res) => {
    try {
        const { amount } = req.body;
        const options = {
            amount: amount * 100, // Convert INR to paise
            currency: 'INR',
            receipt: 'order_rcptid_' + Math.floor(Math.random() * 100000)
        };
        const order = await razorpayInstance.orders.create(options);
        res.json(order);
    } catch (error) {
        console.error('Error creating order:', error);
        res.status(500).send('Error creating order');
    }
});

// Verify Razorpay payment & generate invoice
app.post("/verify-payment", async (req, res) => {
    const { payment_id, order_id, signature, amount } = req.body;

    // 1) Verify signature
    const hmac = crypto.createHmac('sha256', razorpayInstance.key_secret);
    hmac.update(order_id + "|" + payment_id);
    const generatedSignature = hmac.digest('hex');
    if (generatedSignature !== signature) {
        console.error("Signature verification failed");
        return res.status(400).send('Signature verification failed');
    }

    // 2) Prepare data for MySQL insert
    const createdAt = new Date().toISOString().slice(0, 19).replace('T', ' '); // Timestamp
    const payload = {
        order_id,
        payment_id,
        amount: amount / 100, // Convert to INR
        created_at: createdAt // Use the created timestamp
    };

    // 3) Insert into MySQL database
    try {
        const insertQuery = `INSERT INTO orders (order_id, payment_id, amount, created_at) VALUES (?, ?, ?, ?)`;
        const [results] = await db.promise().query(insertQuery, [payload.order_id, payload.payment_id, payload.amount, payload.created_at]);
        console.log("Order inserted into database:", results);
    } catch (err) {
        console.error("Error storing order in MySQL:", err.message);
        return res.status(500).send('Error storing order in database');
    }

    // 4) Generate PDF invoice
    const invoiceDir = path.join(__dirname, "invoices");
    if (!fs.existsSync(invoiceDir)) fs.mkdirSync(invoiceDir);

    const filename = `invoice_${payment_id}.pdf`;
    const filePath = path.join(invoiceDir, filename);
    const doc = new PDFDocument();
    const writeStream = fs.createWriteStream(filePath);

    doc.pipe(writeStream);
    doc.fontSize(20).text("Payment Invoice", { align: "center" });
    doc.moveDown();
    doc.fontSize(14).text(`Payment ID: ${payment_id}`);
    doc.text(`Order ID: ${order_id}`);
    doc.text(`Amount Paid: ₹${amount / 100}`);
    doc.text(`Date: ${new Date().toLocaleString()}`);
    doc.text("Thank you for your payment!");
    doc.end();

    writeStream.on('finish', () => {
        console.log(`Invoice generated: ${filename}`);
        res.json({
            status: "Payment successful",
            invoiceUrl: `http://localhost:3000/invoices/${filename}`
        });
    });

    writeStream.on('error', (err) => {
        console.error("PDF creation error:", err);
        res.status(500).json({ status: "Invoice generation failed" });
    });
});

// Get all orders for the admin dashboard
// Get all orders for the admin dashboard
app.get("/get-orders", async (req, res) => {
    try {
        // Use DATE_FORMAT to ensure proper date formatting (yyyy-mm-dd) without time
        const [rows] = await db.promise().query('SELECT id, order_id, payment_id, amount, DATE_FORMAT(created_at, "%Y-%m-%d") AS created_at_date FROM orders');
        
        console.log("Fetched Orders:", rows); // Log fetched orders to debug
        res.json({ status: "success", orders: rows });
    } catch (error) {
        console.error("Error fetching orders:", error);
        res.status(500).json({ status: "error", message: "Error fetching orders" });
    }
});



// Start server
app.listen(port, () => {
    console.log(`Server running at http://localhost:${port}`);
});
