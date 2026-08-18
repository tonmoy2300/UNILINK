"""
UniLink Database Setup Script
Run this FIRST before running main.py

Usage:
    python database/setup_database.py
"""

import mysql.connector
from mysql.connector import Error
import bcrypt

DB_CONFIG = {
    'host': 'localhost',
    'user': 'root',
    'password': '',          # Change to your MySQL password if needed
    'database': 'unilink_db'
}

TABLES = {}

TABLES['users'] = """
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    bio TEXT,
    department VARCHAR(100),
    batch_year INT,
    gender VARCHAR(20),
    blood_group VARCHAR(5),
    profile_photo_path VARCHAR(255),
    password_hash VARCHAR(255),
    is_admin BOOLEAN DEFAULT FALSE,
    is_active BOOLEAN DEFAULT TRUE,
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
"""

TABLES['interests'] = """
CREATE TABLE IF NOT EXISTS interests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL,
    icon VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
"""

TABLES['user_interests'] = """
CREATE TABLE IF NOT EXISTS user_interests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    interest_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (interest_id) REFERENCES interests(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_interest (user_id, interest_id)
);
"""

TABLES['user_sessions'] = """
CREATE TABLE IF NOT EXISTS user_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) UNIQUE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
"""

TABLES['home_posts'] = """
CREATE TABLE IF NOT EXISTS home_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    content TEXT NOT NULL,
    likes INT DEFAULT 0,
    comments INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
"""

TABLES['post_likes'] = """
CREATE TABLE IF NOT EXISTS post_likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES home_posts(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_post_like (user_id, post_id)
);
"""

TABLES['post_comments'] = """
CREATE TABLE IF NOT EXISTS post_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    post_id INT NOT NULL,
    comment_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES home_posts(id) ON DELETE CASCADE
);
"""

TABLES['clubs'] = """
CREATE TABLE IF NOT EXISTS clubs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    members INT DEFAULT 0,
    category VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_club_name (name)
);
"""

TABLES['club_members'] = """
CREATE TABLE IF NOT EXISTS club_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    club_id INT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    request_message TEXT,
    admin_response TEXT,
    requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    responded_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_club (user_id, club_id)
);
"""

TABLES['club_admins'] = """
CREATE TABLE IF NOT EXISTS club_admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    club_id INT NOT NULL,
    role ENUM('owner', 'admin', 'moderator') DEFAULT 'admin',
    assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
    UNIQUE KEY unique_admin_club (user_id, club_id)
);
"""

TABLES['hangout_messages'] = """
CREATE TABLE IF NOT EXISTS hangout_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sender_id INT NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE
);
"""

TABLES['hangout_offers'] = """
CREATE TABLE IF NOT EXISTS hangout_offers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(50) DEFAULT 'Hangout',
    location VARCHAR(100),
    starts_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
"""

TABLES['hangout_responses'] = """
CREATE TABLE IF NOT EXISTS hangout_responses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    hangout_id INT NOT NULL,
    user_id INT NOT NULL,
    response ENUM('interested','skip') NOT NULL,
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (hangout_id) REFERENCES hangout_offers(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_hangout_response (hangout_id, user_id)
);
"""

TABLES['competition_requests'] = """
CREATE TABLE IF NOT EXISTS competition_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    competition_id INT NOT NULL,
    user_id INT NOT NULL,
    message TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (competition_id) REFERENCES competitions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
"""

TABLES['club_events'] = """
CREATE TABLE IF NOT EXISTS club_events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    club_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    event_date DATE,
    location VARCHAR(100),
    organizer_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE,
    FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE SET NULL
);
"""

TABLES['blood_requests'] = """
CREATE TABLE IF NOT EXISTS blood_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    requester_id INT NOT NULL,
    blood_type VARCHAR(5) NOT NULL,
    reason TEXT,
    urgency ENUM('Normal', 'High', 'Critical') DEFAULT 'Normal',
    status ENUM('open', 'fulfilled', 'closed') DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (requester_id) REFERENCES users(id) ON DELETE CASCADE
);
"""

TABLES['competitions'] = """
CREATE TABLE IF NOT EXISTS competitions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    organizer_id INT,
    date DATE,
    max_participants INT,
    prize_pool VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE SET NULL
);
"""

TABLES['notifications'] = """
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    related_id INT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
"""

DEFAULT_INTERESTS = [
    ('Music', 'music'), ('Sports', 'sports'), ('Gaming', 'gaming'),
    ('Coding', 'coding'), ('Reading', 'reading'), ('Travel', 'travel'),
    ('Photography', 'photography'), ('Art', 'art'), ('Dance', 'dance'),
    ('Cooking', 'cooking'), ('Fitness', 'fitness'), ('Movies', 'movies'),
    ('Science', 'science'), ('Technology', 'technology'), ('Writing', 'writing'),
    ('Design', 'design'),
]


def setup():
    print("=" * 55)
    print("  UNILINK DATABASE SETUP")
    print("=" * 55)

    # Step 1: create database
    try:
        conn = mysql.connector.connect(
            host=DB_CONFIG['host'],
            user=DB_CONFIG['user'],
            password=DB_CONFIG['password']
        )
        cursor = conn.cursor()
        cursor.execute("CREATE DATABASE IF NOT EXISTS unilink_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;")
        conn.commit()
        cursor.close()
        conn.close()
        print("✓ Database created / verified")
    except Error as e:
        print(f"✗ Cannot connect to MySQL: {e}")
        print("\nCheck: Is MySQL/XAMPP running? Is the password correct in DB_CONFIG?")
        return False

    # Step 2: create tables
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()
        for name, sql in TABLES.items():
            cursor.execute(sql)
            print(f"✓ Table '{name}' ready")
        conn.commit()

        # Insert interests
        cursor.executemany(
            "INSERT IGNORE INTO interests (name, icon) VALUES (%s, %s)",
            DEFAULT_INTERESTS
        )
        conn.commit()
        print(f"✓ Interests seeded")

        # Ensure club name uniqueness and club_events organizer support for older databases
        try:
            cursor.execute("ALTER TABLE clubs ADD UNIQUE KEY unique_club_name (name)")
            print("✓ Club name uniqueness enforced")
        except Error:
            pass
        try:
            cursor.execute("ALTER TABLE club_events ADD COLUMN organizer_id INT NULL")
            print("✓ club_events organizer_id column ensured")
        except Error:
            pass
        try:
            cursor.execute(
                "ALTER TABLE club_events ADD CONSTRAINT fk_club_events_organizer FOREIGN KEY (organizer_id) REFERENCES users(id) ON DELETE SET NULL"
            )
            print("✓ club_events organizer foreign key ensured")
        except Error:
            pass

        # Insert demo clubs
        demo_clubs = [
            ('Programming Club', 'A place for coders and tech enthusiasts.', 'Technology'),
            ('Photography Society', 'Capture moments, share stories.', 'Arts'),
            ('Debate Club', 'Sharpen your arguments and public speaking.', 'Academic'),
            ('Sports Club', 'Football, cricket, badminton and more.', 'Sports'),
            ('Music Band', 'Play, compose and perform together.', 'Arts'),
        ]
        cursor.executemany(
            "INSERT IGNORE INTO clubs (name, description, category) VALUES (%s, %s, %s)",
            demo_clubs
        )
        conn.commit()
        print(f"✓ Demo clubs seeded")

        # Insert demo competitions
        demo_comps = [
            ('Hackathon 2025', 'Build something amazing in 24 hours.', None, '2025-06-15', 100, '$500 + Trophies'),
            ('Photography Contest', 'Best photo wins a DSLR camera.', None, '2025-05-20', 50, 'DSLR Camera'),
            ('Debate Championship', 'University inter-department debate.', None, '2025-07-01', 32, 'Trophy + Certificate'),
        ]
        cursor.executemany(
            "INSERT IGNORE INTO competitions (name, description, organizer_id, date, max_participants, prize_pool) VALUES (%s,%s,%s,%s,%s,%s)",
            demo_comps
        )
        conn.commit()
        print(f"✓ Demo competitions seeded")

        # Seed some hangout offers and club events after the core schema is ready
        cursor.execute("SELECT id FROM users WHERE email='alice.johnson@university.edu'")
        alice = cursor.fetchone()
        if alice:
            cursor.execute("SELECT id FROM users WHERE email='bob.smith@university.edu'")
            bob = cursor.fetchone()
            cursor.execute("SELECT id FROM users WHERE email='carol.white@university.edu'")
            carol = cursor.fetchone()
            if bob and carol:
                offers = [
                    (bob[0], 'Study group: Data Structures',
                     'Looking for 2 teammates to review algorithms and build a study plan before finals.',
                     'Study', 'Library Cafe', None),
                    (carol[0], 'Coffee & College Chat',
                     'Anyone up for coffee and a campus walk tomorrow afternoon?',
                     'Hangout', 'Campus Cafe', None),
                ]
                cursor.executemany(
                    "INSERT IGNORE INTO hangout_offers (user_id,title,description,category,location,starts_at) VALUES (%s,%s,%s,%s,%s,%s)",
                    offers
                )
                conn.commit()
                print("✓ Demo hangout offers seeded")

                events = [
                    (1, 'Programming Workshop', 'Intro to Python and open lab for beginners.', '2025-06-10', 'Room 204', alice[0]),
                    (2, 'Photography Walk', 'Meet at the quad and capture campus life together.', '2025-05-22', 'Main Quad', alice[0]),
                ]
                cursor.executemany(
                    "INSERT IGNORE INTO club_events (club_id,title,description,event_date,location,organizer_id) VALUES (%s,%s,%s,%s,%s,%s)",
                    events
                )
                conn.commit()
                print("✓ Demo club events seeded")

        cursor.close()
        conn.close()
    except Error as e:
        print(f"✗ Table/data error: {e}")
        return False

    # Step 3: create demo users with hashed passwords
    try:
        conn = mysql.connector.connect(**DB_CONFIG)
        cursor = conn.cursor()

        admin_hash = bcrypt.hashpw(b'admin123', bcrypt.gensalt()).decode()
        user_hash  = bcrypt.hashpw(b'password123', bcrypt.gensalt()).decode()

        demo_users = [
            ('Alice Johnson',  'alice_johnson',  'alice.johnson@university.edu',  '555-0101', 'Computer Science student | Love coding and gaming', 'Computer Science',      2023, 'Female', 'O+',  admin_hash, True),
            ('Bob Smith',      'bob_smith',      'bob.smith@university.edu',      '555-0102', 'Engineering student | Sports enthusiast',           'Mechanical Engineering', 2024, 'Male',   'A+',  user_hash,  False),
            ('Carol White',    'carol_white',    'carol.white@university.edu',    '555-0103', 'Business major | Love traveling and photography',   'Business Administration',2023, 'Female', 'B+',  user_hash,  False),
            ('David Brown',    'david_brown',    'david.brown@university.edu',    '555-0104', 'Music student | DJ and producer',                   'Fine Arts',              2025, 'Male',   'AB+', user_hash,  False),
            ('Emma Davis',     'emma_davis',     'emma.davis@university.edu',     '555-0105', 'Biology student | Fitness and cooking',              'Biology',               2024, 'Female', 'O-',  user_hash,  False),
        ]

        for u in demo_users:
            cursor.execute("""
                INSERT INTO users
                  (full_name, username, email, phone, bio, department, batch_year,
                   gender, blood_group, password_hash, is_admin, is_active)
                VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,TRUE)
                ON DUPLICATE KEY UPDATE
                    full_name=VALUES(full_name),
                    username=VALUES(username),
                    phone=VALUES(phone),
                    bio=VALUES(bio),
                    department=VALUES(department),
                    batch_year=VALUES(batch_year),
                    gender=VALUES(gender),
                    blood_group=VALUES(blood_group),
                    password_hash=VALUES(password_hash),
                    is_admin=VALUES(is_admin),
                    is_active=TRUE
            """, u)
        conn.commit()
        print("✓ Demo users created / updated")

        # Demo posts
        cursor.execute("SELECT id FROM users WHERE email='alice.johnson@university.edu'")
        row = cursor.fetchone()
        if row:
            uid = row[0]
            posts = [
                (uid, "Welcome to UniLink! 🎉 Excited to connect with everyone on campus."),
                (uid, "Anyone else staying late in the library tonight? Study group for finals?"),
            ]
            cursor.executemany("INSERT IGNORE INTO home_posts (user_id, content) VALUES (%s,%s)", posts)

        cursor.execute("SELECT id FROM users WHERE email='bob.smith@university.edu'")
        row = cursor.fetchone()
        if row:
            uid = row[0]
            cursor.execute("INSERT IGNORE INTO home_posts (user_id, content) VALUES (%s,%s)",
                           (uid, "Just finished our robotics project! Three months of work and it actually works! 🤖"))

        conn.commit()

        # Demo blood requests
        cursor.execute("SELECT id FROM users WHERE email='carol.white@university.edu'")
        row = cursor.fetchone()
        if row:
            cursor.execute("""
                INSERT IGNORE INTO blood_requests (requester_id, blood_type, reason, urgency)
                VALUES (%s,'O+','Scheduled surgery next week','High')
            """, (row[0],))

        cursor.execute("SELECT id FROM users WHERE email='emma.davis@university.edu'")
        row = cursor.fetchone()
        if row:
            cursor.execute("""
                INSERT IGNORE INTO blood_requests (requester_id, blood_type, reason, urgency)
                VALUES (%s,'B+','Emergency accident victim','Critical')
            """, (row[0],))

        conn.commit()
        print("✓ Demo posts & blood requests created")

        # Demo hangout messages
        cursor.execute("SELECT id FROM users ORDER BY id LIMIT 3")
        uids = [r[0] for r in cursor.fetchall()]
        if uids:
            msgs = [
                (uids[0], "Hey everyone! Anyone free for lunch?"),
                (uids[1 % len(uids)], "I'm free after 1pm! Let's go to the cafeteria."),
                (uids[2 % len(uids)], "Count me in! 😄"),
            ]
            cursor.executemany("INSERT IGNORE INTO hangout_messages (sender_id, message) VALUES (%s,%s)", msgs)
            conn.commit()
            print("✓ Demo hangout messages created")

        # Make alice admin of first two clubs
        cursor.execute("SELECT id FROM users WHERE email='alice.johnson@university.edu'")
        row = cursor.fetchone()
        if row:
            alice_id = row[0]
            cursor.execute("SELECT id FROM clubs LIMIT 2")
            for club_row in cursor.fetchall():
                cursor.execute("INSERT IGNORE INTO club_admins (user_id, club_id, role) VALUES (%s,%s,'owner')",
                               (alice_id, club_row[0]))
            conn.commit()
            print("✓ Club admins configured")

        cursor.close()
        conn.close()
    except Error as e:
        print(f"✗ Demo data error: {e}")

    print("\n" + "=" * 55)
    print("  SETUP COMPLETE!")
    print("=" * 55)
    print("\nDemo accounts:")
    print("  alice.johnson@university.edu  /  admin123  (Admin)")
    print("  bob.smith@university.edu      /  password123")
    print("  carol.white@university.edu    /  password123")
    print("\nRun:  python main.py")
    return True


if __name__ == "__main__":
    setup()
