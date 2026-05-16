#!/usr/bin/env python3
"""
Initialize the database with schema
"""

import os
from pathlib import Path

import mysql.connector
from mysql.connector import Error

SCHEMA_PATH = Path(os.environ.get('NM_SCHEMA', 'schema.sql'))

DB_HOST = os.environ.get('NM_DB_HOST', 'localhost')
DB_PORT = int(os.environ.get('NM_DB_PORT', '3306'))
DB_USER = os.environ.get('NM_DB_USER', 'root')
DB_PASS = os.environ.get('NM_DB_PASS', '')

# Read the schema file
schema = SCHEMA_PATH.read_text(encoding='utf-8')

# Connect to MySQL and execute schema
try:
    conn = mysql.connector.connect(
        host=DB_HOST,
        port=DB_PORT,
        user=DB_USER,
        password=DB_PASS,
        autocommit=False,
    )
    
    cursor = conn.cursor()

    for result in cursor.execute(schema, multi=True):
        # Force iteration so all statements are executed
        _ = result
    
    conn.commit()
    print("\n[+] Database initialized successfully!")
    cursor.close()
    conn.close()
    
except Error as err:
    print(f"[!] Error: {err}")
    print("\nMake sure:")
    print("1. MySQL/XAMPP is running")
    print("2. Credentials are correct")
    print("\nYou can override connection settings with environment variables:")
    print("- NM_DB_HOST (default: localhost)")
    print("- NM_DB_PORT (default: 3306)")
    print("- NM_DB_USER (default: root)")
    print("- NM_DB_PASS (default: empty)")
    print("- NM_SCHEMA  (default: schema.sql)")
