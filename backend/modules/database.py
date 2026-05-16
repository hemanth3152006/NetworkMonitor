#!/usr/bin/env python3
"""
Database Management Module
"""

import mysql.connector
from mysql.connector import Error
from datetime import datetime

class DatabaseManager:
    def __init__(self, config):
        self.config = config
    
    def connect(self):
        """Create database connection"""
        try:
            conn = mysql.connector.connect(**self.config)
            return conn
        except Error as e:
            print(f"Error connecting to database: {e}")
            return None
    
    def execute_query(self, query, params=None):
        """Execute a query (INSERT, UPDATE, DELETE)"""
        conn = self.connect()
        if not conn:
            return False
        
        try:
            cursor = conn.cursor()
            if params:
                cursor.execute(query, params)
            else:
                cursor.execute(query)
            conn.commit()
            cursor.close()
            conn.close()
            return True
        except Error as e:
            print(f"Query execution error: {e}")
            return False
    
    def fetch_query(self, query, params=None):
        """Fetch data from database"""
        conn = self.connect()
        if not conn:
            return None
        
        try:
            cursor = conn.cursor(dictionary=True)
            if params:
                cursor.execute(query, params)
            else:
                cursor.execute(query)
            result = cursor.fetchall()
            cursor.close()
            conn.close()
            return result
        except Error as e:
            print(f"Query fetch error: {e}")
            return None
    
    def fetch_one(self, query, params=None):
        """Fetch single row from database"""
        conn = self.connect()
        if not conn:
            return None
        
        try:
            cursor = conn.cursor(dictionary=True)
            if params:
                cursor.execute(query, params)
            else:
                cursor.execute(query)
            result = cursor.fetchone()
            cursor.close()
            conn.close()
            return result
        except Error as e:
            print(f"Query fetch error: {e}")
            return None
