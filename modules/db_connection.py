"""
Database Connection Module for UniLink.
Handles all MySQL connections.

Edit DB_CONFIG below to match your MySQL setup.
"""

import mysql.connector
from mysql.connector import Error


class DatabaseConnection:
    """Singleton database connection manager."""

    _config = {
        'host': 'localhost',
        'user': 'root',
        'password': '',           # Your MySQL password (blank for XAMPP default)
        'database': 'unilink_db',
        'autocommit': False
    }

    _instance = None

    def __new__(cls):
        if cls._instance is None:
            cls._instance = super().__new__(cls)
            cls._instance._connection = None
        return cls._instance

    def get_connection(self):
        try:
            if self._connection is None or not self._connection.is_connected():
                self._connection = mysql.connector.connect(**self._config)
            return self._connection
        except Error as e:
            raise ConnectionError(
                f"Cannot connect to MySQL: {e}\n"
                "Make sure MySQL is running and run: python database/setup_database.py"
            )

    def close(self):
        if self._connection and self._connection.is_connected():
            self._connection.close()
            self._connection = None

    def test(self):
        try:
            conn = self.get_connection()
            cursor = conn.cursor()
            cursor.execute("SELECT 1")
            cursor.fetchone()
            cursor.close()
            return True
        except Exception:
            return False


class DatabaseManager:
    """Helper for executing queries."""

    def __init__(self):
        self.db_connection = DatabaseConnection()

    def fetch_all(self, query, params=None):
        conn = self.db_connection.get_connection()
        cursor = conn.cursor(dictionary=True)
        try:
            cursor.execute(query, params or ())
            return cursor.fetchall()
        except Error as e:
            print(f"[DB fetch_all error] {e}")
            return []
        finally:
            cursor.close()

    def fetch_one(self, query, params=None):
        conn = self.db_connection.get_connection()
        cursor = conn.cursor(dictionary=True)
        try:
            cursor.execute(query, params or ())
            return cursor.fetchone()
        except Error as e:
            print(f"[DB fetch_one error] {e}")
            return None
        finally:
            cursor.close()

    def execute(self, query, params=None):
        conn = self.db_connection.get_connection()
        cursor = conn.cursor()
        try:
            cursor.execute(query, params or ())
            conn.commit()
            return cursor.lastrowid if cursor.lastrowid else cursor.rowcount
        except Error as e:
            conn.rollback()
            print(f"[DB execute error] {e}")
            return 0
        finally:
            cursor.close()

    def execute_many(self, query, params_list):
        conn = self.db_connection.get_connection()
        cursor = conn.cursor()
        try:
            cursor.executemany(query, params_list)
            conn.commit()
            return cursor.rowcount
        except Error as e:
            conn.rollback()
            print(f"[DB execute_many error] {e}")
            return 0
        finally:
            cursor.close()
