require('dotenv').config();
const express = require('express');
const session = require('express-session');
const mysql = require('mysql2/promise');
const bcrypt = require('bcrypt');
const path = require('path');

const app = express();
const PORT = process.env.PORT || 3000;

// Database connection
let db;
async function initDB() {
    try {
        db = await mysql.createConnection({
            host: process.env.DB_HOST || 'localhost',
            user: process.env.DB_USER || 'root',
            password: process.env.DB_PASSWORD || '',
            database: process.env.DB_NAME || 'isp_management'
        });
        console.log('Database connected');
    } catch (error) {
        console.error('Database connection failed:', error);
        process.exit(1);
    }
}

// Middleware
app.use(express.urlencoded({ extended: true }));
app.use(express.json());
app.use(session({
    secret: process.env.SESSION_SECRET || 'your-secret-key',
    resave: false,
    saveUninitialized: false,
    cookie: { secure: false } // Set to true in production with HTTPS
}));
app.use(express.static(path.join(__dirname, 'assets')));
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));

// Authentication middleware
function requireLogin(req, res, next) {
    if (req.session.userId) {
        return next();
    }
    res.redirect('/login');
}

function requirePermission(module, action = 'read') {
    return async (req, res, next) => {
        if (!req.session.userId) {
            return res.redirect('/login');
        }

        if (req.session.role === 'admin') {
            return next();
        }

        const permissions = req.session.permissions || {};
        if (!permissions[module]) {
            return res.status(403).send('Access denied');
        }

        const modulePerms = permissions[module];
        if (modulePerms === 'all' || modulePerms === action ||
            (Array.isArray(modulePerms) && modulePerms.includes(action))) {
            return next();
        }

        res.status(403).send('Access denied');
    };
}

// Routes
app.get('/', (req, res) => {
    res.redirect('/login');
});

app.get('/login', (req, res) => {
    if (req.session.userId) {
        return res.redirect('/dashboard');
    }
    res.render('login', { error: null });
});

app.post('/login', async (req, res) => {
    const { username, password } = req.body;

    try {
        const [users] = await db.execute(
            `SELECT u.*, r.name as role_name, r.permissions as role_permissions
             FROM users u
             JOIN roles r ON u.role_id = r.id
             WHERE u.username = ? AND u.is_active = 1`,
            [username]
        );

        if (users.length === 0) {
            return res.render('login', { error: 'Invalid username or password' });
        }

        const user = users[0];
        const isValidPassword = await bcrypt.compare(password, user.password);

        if (!isValidPassword) {
            return res.render('login', { error: 'Invalid username or password' });
        }

        req.session.userId = user.id;
        req.session.username = user.username;
        req.session.role = user.role_name;
        req.session.firstName = user.first_name;
        req.session.lastName = user.last_name;

        let permissions = {};
        try {
            permissions = JSON.parse(user.role_permissions);
        } catch (e) {
            permissions = {};
        }

        req.session.permissions = permissions;

        res.redirect('/dashboard');
    } catch (error) {
        console.error('Login error:', error);
        res.render('login', { error: 'Login failed' });
    }
});

app.get('/logout', (req, res) => {
    req.session.destroy();
    res.redirect('/login');
});

app.get('/dashboard', requireLogin, async (req, res) => {
    try {
        // Get stats
        const [customerStats] = await db.execute(`
            SELECT
                COUNT(*) as total_customers,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_customers
            FROM customers
        `);

        const [billingStats] = await db.execute(`
            SELECT
                SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_invoices
            FROM invoices
        `);

        const [subscriptionStats] = await db.execute(`
            SELECT
                COUNT(*) as total_subscriptions,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_subscriptions
            FROM subscriptions
        `);

        // Recent invoices
        const [recentInvoices] = await db.execute(`
            SELECT i.*, c.first_name, c.last_name
            FROM invoices i
            JOIN customers c ON i.customer_id = c.id
            ORDER BY i.created_at DESC
            LIMIT 5
        `);

        // Expiring subscriptions
        const [expiringSubs] = await db.execute(`
            SELECT s.*, c.first_name, c.last_name
            FROM subscriptions s
            JOIN customers c ON s.customer_id = c.id
            WHERE s.end_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
            AND s.status = 'active'
            ORDER BY s.end_date ASC
            LIMIT 5
        `);

        // Monthly revenue
        const currentMonth = new Date().toISOString().slice(0, 7);
        const [revenue] = await db.execute(`
            SELECT COALESCE(SUM(total_amount), 0) as revenue
            FROM invoices
            WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
            AND status = 'paid'
        `, [currentMonth]);

        res.render('dashboard', {
            user: {
                id: req.session.userId,
                username: req.session.username,
                role: req.session.role,
                firstName: req.session.firstName,
                lastName: req.session.lastName
            },
            stats: {
                customers: customerStats[0],
                billing: billingStats[0],
                subscriptions: subscriptionStats[0]
            },
            recentInvoices,
            expiringSubscriptions: expiringSubs,
            monthlyRevenue: revenue[0].revenue || 0
        });
    } catch (error) {
        console.error('Dashboard error:', error);
        res.status(500).send('Internal server error');
    }
});

// API route for AJAX dashboard updates
app.get('/api/dashboard', requireLogin, async (req, res) => {
    try {
        // Similar to dashboard but return JSON
        const [customerStats] = await db.execute(`
            SELECT COUNT(*) as total_customers,
                   SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_customers
            FROM customers
        `);

        const [billingStats] = await db.execute(`
            SELECT SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_invoices
            FROM invoices
        `);

        const [subscriptionStats] = await db.execute(`
            SELECT COUNT(*) as total_subscriptions,
                   SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_subscriptions
            FROM subscriptions
        `);

        const currentMonth = new Date().toISOString().slice(0, 7);
        const [revenue] = await db.execute(`
            SELECT COALESCE(SUM(total_amount), 0) as revenue
            FROM invoices
            WHERE DATE_FORMAT(created_at, '%Y-%m') = ?
            AND status = 'paid'
        `, [currentMonth]);

        res.json({
            success: true,
            customerStats: customerStats[0],
            billingStats: billingStats[0],
            subscriptionStats: subscriptionStats[0],
            currentMonthRevenue: revenue[0].revenue || 0
        });
    } catch (error) {
        console.error('Dashboard API error:', error);
        res.status(500).json({ success: false, error: 'Internal server error' });
    }
});

// Stub routes for other pages
app.get('/customers', requireLogin, requirePermission('customers'), (req, res) => {
    res.send('Customers page - TODO: implement');
});

app.get('/billing', requireLogin, requirePermission('billing'), (req, res) => {
    res.send('Billing page - TODO: implement');
});

app.get('/packages', requireLogin, requirePermission('packages'), (req, res) => {
    res.send('Packages page - TODO: implement');
});

app.get('/reports', requireLogin, requirePermission('reports'), (req, res) => {
    res.send('Reports page - TODO: implement');
});

app.get('/user_management', requireLogin, requirePermission('users'), (req, res) => {
    res.send('User Management page - TODO: implement');
});

app.get('/subscriptions', requireLogin, requirePermission('packages'), (req, res) => {
    res.send('Subscriptions page - TODO: implement');
});

// Initialize database and start server
initDB().then(() => {
    app.listen(PORT, () => {
        console.log(`Server running on port ${PORT}`);
    });
}).catch(error => {
    console.error('Failed to start server:', error);
});