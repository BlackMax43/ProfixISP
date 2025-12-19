const { Pool } = require('pg');

const pool = new Pool({
  host: 'dpg-d52hdmfpm1nc73eoa3c0-a.virginia-postgres.render.com',
  port: 5432,
  database: 'isp_db_2hxs',
  user: 'isp_db_2hxs_user',
  password: 'wV78KbhVzzJlz3FoYZXBdkTYBMDa9yZ6',
  ssl: {
    rejectUnauthorized: false
  }
});

const fs = require('fs');

async function setupDatabase() {
  try {
    console.log('Connecting to database...');
    const schema = fs.readFileSync('database/postgres_schema.sql', 'utf8');
    console.log('Running schema...');
    await pool.query(schema);
    console.log('✅ Database setup complete!');

    // Test the connection
    const result = await pool.query('SELECT COUNT(*) as user_count FROM users');
    console.log(`📊 Created ${result.rows[0].user_count} users`);

  } catch (error) {
    console.error('❌ Error:', error.message);
  } finally {
    await pool.end();
    console.log('Database connection closed.');
  }
}

setupDatabase();