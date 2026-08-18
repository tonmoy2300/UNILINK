"""
Profile Manager Module for UniLink.
All user, post, club, and authentication operations.
"""

import bcrypt
import secrets
from datetime import datetime, timedelta
from modules.db_connection import DatabaseManager


class ProfileManager:

    def __init__(self):
        self.db = DatabaseManager()

    # ──────────────────────────────────────────
    # AUTH
    # ──────────────────────────────────────────

    def hash_password(self, password):
        return bcrypt.hashpw(password.encode('utf-8'), bcrypt.gensalt()).decode('utf-8')

    def verify_password(self, password, hashed):
        try:
            return bcrypt.checkpw(password.encode('utf-8'), hashed.encode('utf-8'))
        except Exception:
            return False

    def register_user(self, data):
        """Register a new user. Returns user_id or None."""
        # check email uniqueness
        if self.db.fetch_one("SELECT id FROM users WHERE email=%s", (data.get('email',''),)):
            return None
        # check username uniqueness
        if self.db.fetch_one("SELECT id FROM users WHERE username=%s", (data.get('username',''),)):
            return None

        pw = data.get('password') or 'password123'
        pw_hash = self.hash_password(pw)

        return self.db.execute("""
            INSERT INTO users
              (full_name, username, email, phone, bio, department,
               batch_year, gender, blood_group, password_hash, is_active)
            VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s,TRUE)
        """, (
            data.get('name',''),
            data.get('username',''),
            data.get('email',''),
            data.get('phone',''),
            data.get('bio',''),
            data.get('dept',''),
            data.get('batch') or None,
            data.get('gender',''),
            data.get('blood',''),
            pw_hash,
        )) or None

    def authenticate_user(self, login, password):
        """Authenticate by email or username. Returns user dict or None."""
        user = self.db.fetch_one(
            "SELECT * FROM users WHERE (email=%s OR username=%s) AND is_active=TRUE",
            (login, login)
        )
        if user and user.get('password_hash'):
            if self.verify_password(password, user['password_hash']):
                self.db.execute("UPDATE users SET last_login=NOW() WHERE id=%s", (user['id'],))
                return user
        return None

    def create_session(self, user_id):
        token = secrets.token_urlsafe(32)
        expires = datetime.now() + timedelta(days=7)
        self.db.execute(
            "INSERT INTO user_sessions (user_id, session_token, expires_at) VALUES (%s,%s,%s)",
            (user_id, token, expires)
        )
        return token

    def logout_user(self, token):
        self.db.execute("DELETE FROM user_sessions WHERE session_token=%s", (token,))

    def activate_all_users(self):
        """Fix legacy data where is_active is NULL."""
        self.db.execute("UPDATE users SET is_active=TRUE WHERE is_active IS NULL")

    # ──────────────────────────────────────────
    # USERS / PROFILE
    # ──────────────────────────────────────────

    def get_user(self, user_id):
        return self.db.fetch_one("SELECT * FROM users WHERE id=%s", (user_id,))

    def get_user_by_email(self, email):
        return self.db.fetch_one("SELECT * FROM users WHERE email=%s", (email,))

    def get_user_by_username(self, username):
        return self.db.fetch_one("SELECT * FROM users WHERE username=%s", (username,))

    def get_all_users(self):
        return self.db.fetch_all("SELECT * FROM users ORDER BY created_at DESC")

    def get_all_clubs(self):
        return self.db.fetch_all("SELECT * FROM clubs ORDER BY name")

    def update_user(self, user_id, data):
        allowed = ['full_name','email','phone','bio','department',
                   'batch_year','gender','blood_group','profile_photo_path']
        sets, vals = [], []
        for f in allowed:
            if f in data:
                sets.append(f"{f}=%s")
                vals.append(data[f])
        if not sets:
            return False
        vals.append(user_id)
        return self.db.execute(
            f"UPDATE users SET {', '.join(sets)} WHERE id=%s", vals
        ) >= 0

    def create_user(self, data):
        return self.db.execute("""
            INSERT INTO users
              (full_name, username, email, phone, bio, department,
               batch_year, gender, blood_group, profile_photo_path)
            VALUES (%s,%s,%s,%s,%s,%s,%s,%s,%s,%s)
        """, (
            data.get('full_name',''),
            data.get('username',''),
            data.get('email',''),
            data.get('phone',''),
            data.get('bio',''),
            data.get('department',''),
            data.get('batch_year', None),
            data.get('gender',''),
            data.get('blood_group',''),
            data.get('profile_photo_path',''),
        )) or None

    # ──────────────────────────────────────────
    # INTERESTS
    # ──────────────────────────────────────────

    def get_all_interests(self):
        return self.db.fetch_all("SELECT * FROM interests ORDER BY name")

    def get_user_interests(self, user_id):
        rows = self.db.fetch_all("""
            SELECT i.name FROM interests i
            JOIN user_interests ui ON i.id=ui.interest_id
            WHERE ui.user_id=%s ORDER BY i.name
        """, (user_id,))
        return [r['name'] for r in rows]

    def update_user_interests(self, user_id, interest_names):
        self.db.execute("DELETE FROM user_interests WHERE user_id=%s", (user_id,))
        for name in interest_names:
            row = self.db.fetch_one("SELECT id FROM interests WHERE name=%s", (name,))
            if row:
                self.db.execute(
                    "INSERT IGNORE INTO user_interests (user_id, interest_id) VALUES (%s,%s)",
                    (user_id, row['id'])
                )

    def add_user_interest(self, user_id, interest_name):
        row = self.db.fetch_one("SELECT id FROM interests WHERE name=%s", (interest_name,))
        if row:
            self.db.execute(
                "INSERT IGNORE INTO user_interests (user_id, interest_id) VALUES (%s,%s)",
                (user_id, row['id'])
            )
            return True
        return False

    def delete_post(self, user_id, post_id):
        """Delete a post. Only the owner or admin can delete."""
        user = self.get_user(user_id)
        row = self.db.fetch_one("SELECT user_id FROM home_posts WHERE id=%s", (post_id,))
        if not row:
            return False
        if row['user_id'] != user_id and not (user and user.get('is_admin')):
            return False
        self.db.execute("DELETE FROM post_likes WHERE post_id=%s", (post_id,))
        self.db.execute("DELETE FROM post_comments WHERE post_id=%s", (post_id,))
        return self.db.execute("DELETE FROM home_posts WHERE id=%s", (post_id,)) > 0

    def delete_hangout_offer(self, user_id, offer_id):
        """Delete a hangout offer. Only the owner or admin can delete."""
        user = self.get_user(user_id)
        row = self.db.fetch_one("SELECT user_id FROM hangout_offers WHERE id=%s", (offer_id,))
        if not row:
            return False
        if row['user_id'] != user_id and not (user and user.get('is_admin')):
            return False
        self.db.execute("DELETE FROM hangout_responses WHERE hangout_id=%s", (offer_id,))
        return self.db.execute("DELETE FROM hangout_offers WHERE id=%s", (offer_id,)) > 0

    def delete_blood_request(self, user_id, request_id):
        """Delete a blood request. Only the requester or admin can delete."""
        user = self.get_user(user_id)
        row = self.db.fetch_one("SELECT requester_id FROM blood_requests WHERE id=%s", (request_id,))
        if not row:
            return False
        if row['requester_id'] != user_id and not (user and user.get('is_admin')):
            return False
        return self.db.execute("DELETE FROM blood_requests WHERE id=%s", (request_id,)) > 0

    def delete_competition(self, user_id, competition_id):
        """Delete a competition. Only the organizer or admin can delete."""
        user = self.get_user(user_id)
        row = self.db.fetch_one("SELECT organizer_id FROM competitions WHERE id=%s", (competition_id,))
        if not row:
            return False
        if row['organizer_id'] != user_id and not (user and user.get('is_admin')):
            return False
        return self.db.execute("DELETE FROM competitions WHERE id=%s", (competition_id,)) > 0

    def delete_club_event(self, user_id, event_id):
        """Delete a club event. Only the creator or admin can delete."""
        user = self.get_user(user_id)
        row = self.db.fetch_one("SELECT organizer_id FROM club_events WHERE id=%s", (event_id,))
        if row is None:
            # If the column does not exist or query failed, allow admin to delete existing events.
            event_exists = self.db.fetch_one("SELECT id FROM club_events WHERE id=%s", (event_id,))
            if not event_exists:
                return False
            if not (user and user.get('is_admin')):
                return False
            return self.db.execute("DELETE FROM club_events WHERE id=%s", (event_id,)) > 0
        if row.get('organizer_id') != user_id and not (user and user.get('is_admin')):
            return False
        return self.db.execute("DELETE FROM club_events WHERE id=%s", (event_id,)) > 0

    def delete_club(self, user_id, club_id):
        """Delete a club. Only a global admin can delete a club."""
        user = self.get_user(user_id)
        if not user or not user.get('is_admin'):
            return False
        return self.db.execute("DELETE FROM clubs WHERE id=%s", (club_id,)) > 0

    # ──────────────────────────────────────────
    # NOTIFICATIONS

    def create_notification(self, user_id, notif_type, message, related_id=None):
        """Create a notification for a user."""
        return self.db.execute(
            "INSERT INTO notifications (user_id, type, message, related_id) VALUES (%s,%s,%s,%s)",
            (user_id, notif_type, message, related_id)
        ) > 0

    def get_notifications(self, user_id, limit=50):
        return self.db.fetch_all(
            "SELECT * FROM notifications WHERE user_id=%s ORDER BY created_at DESC LIMIT %s",
            (user_id, limit)
        )

    def get_unread_notification_count(self, user_id):
        row = self.db.fetch_one(
            "SELECT COUNT(*) AS cnt FROM notifications WHERE user_id=%s AND is_read=FALSE",
            (user_id,)
        )
        return row['cnt'] if row else 0

    def mark_notification_read(self, notification_id):
        return self.db.execute(
            "UPDATE notifications SET is_read=TRUE WHERE id=%s", (notification_id,)
        ) > 0

    def mark_all_notifications_read(self, user_id):
        return self.db.execute(
            "UPDATE notifications SET is_read=TRUE WHERE user_id=%s AND is_read=FALSE", (user_id,)
        ) >= 0

    # ──────────────────────────────────────────
    # POSTS (with notifications)
    # ──────────────────────────────────────────

    def create_post(self, user_id, content):
        return self.db.execute(
            "INSERT INTO home_posts (user_id, content) VALUES (%s,%s)",
            (user_id, content)
        ) > 0

    def has_liked_post(self, user_id, post_id):
        return bool(self.db.fetch_one(
            "SELECT id FROM post_likes WHERE user_id=%s AND post_id=%s",
            (user_id, post_id)
        ))

    def like_post(self, user_id, post_id):
        if not self.has_liked_post(user_id, post_id):
            self.db.execute("INSERT IGNORE INTO post_likes (user_id,post_id) VALUES (%s,%s)", (user_id, post_id))
            self.db.execute("UPDATE home_posts SET likes=likes+1 WHERE id=%s", (post_id,))
            # Notify post owner
            post = self.db.fetch_one("SELECT user_id FROM home_posts WHERE id=%s", (post_id,))
            liker = self.get_user(user_id)
            if post and liker and post['user_id'] != user_id:
                self.create_notification(
                    post['user_id'], 'like',
                    f"❤️ {liker['full_name']} liked your post.", post_id
                )
            return True
        return False

    def unlike_post(self, user_id, post_id):
        if self.has_liked_post(user_id, post_id):
            self.db.execute("DELETE FROM post_likes WHERE user_id=%s AND post_id=%s", (user_id, post_id))
            self.db.execute("UPDATE home_posts SET likes=GREATEST(0,likes-1) WHERE id=%s", (post_id,))
            return True
        return False

    def add_comment(self, user_id, post_id, text):
        ok = self.db.execute(
            "INSERT INTO post_comments (user_id,post_id,comment_text) VALUES (%s,%s,%s)",
            (user_id, post_id, text)
        ) > 0
        if ok:
            self.db.execute("UPDATE home_posts SET comments=comments+1 WHERE id=%s", (post_id,))
            # Notify post owner
            post = self.db.fetch_one("SELECT user_id FROM home_posts WHERE id=%s", (post_id,))
            commenter = self.get_user(user_id)
            if post and commenter and post['user_id'] != user_id:
                preview = text[:60] + ('…' if len(text) > 60 else '')
                self.create_notification(
                    post['user_id'], 'comment',
                    f"💬 {commenter['full_name']} commented: \"{preview}\"", post_id
                )
        return ok

    def get_post_comments(self, post_id):
        return self.db.fetch_all("""
            SELECT pc.*, u.full_name AS user_name, u.department AS user_dept
            FROM post_comments pc
            JOIN users u ON pc.user_id=u.id
            WHERE pc.post_id=%s ORDER BY pc.created_at ASC
        """, (post_id,))

    # ──────────────────────────────────────────
    # HANGOUT SWIPES

    def get_hangout_offers(self, user_id):
        return self.db.fetch_all("""
            SELECT ho.*, u.full_name, u.department, u.batch_year
            FROM hangout_offers ho
            JOIN users u ON ho.user_id=u.id
            WHERE ho.user_id != %s
            ORDER BY ho.created_at DESC
            LIMIT 50
        """, (user_id,))

    def create_hangout_offer(self, user_id, title, description, category, location, starts_at):
        return self.db.execute(
            "INSERT INTO hangout_offers (user_id,title,description,category,location,starts_at) VALUES (%s,%s,%s,%s,%s,%s)",
            (user_id, title, description, category, location, starts_at)
        ) > 0

    def record_hangout_response(self, hangout_id, user_id, response, message=None):
        existing = self.db.fetch_one(
            "SELECT id FROM hangout_responses WHERE hangout_id=%s AND user_id=%s",
            (hangout_id, user_id)
        )
        if existing:
            ok = self.db.execute(
                "UPDATE hangout_responses SET response=%s, message=%s, created_at=NOW() WHERE id=%s",
                (response, message, existing['id'])
            ) > 0
        else:
            ok = self.db.execute(
                "INSERT INTO hangout_responses (hangout_id,user_id,response,message) VALUES (%s,%s,%s,%s)",
                (hangout_id, user_id, response, message)
            ) > 0
        # Notify hangout creator when someone is interested
        if ok and response == 'interested':
            offer = self.db.fetch_one("SELECT user_id, title FROM hangout_offers WHERE id=%s", (hangout_id,))
            responder = self.get_user(user_id)
            if offer and responder and offer['user_id'] != user_id:
                notif_msg = f"🙋 {responder['full_name']} is interested in your hangout: \"{offer['title']}\""
                if message:
                    notif_msg += f' — "{message[:50]}"'
                self.create_notification(offer['user_id'], 'hangout_interest', notif_msg, hangout_id)
        return ok

    def get_hangout_interest_count(self, hangout_id):
        row = self.db.fetch_one(
            "SELECT COUNT(*) AS count FROM hangout_responses WHERE hangout_id=%s AND response='interested'",
            (hangout_id,)
        )
        return row['count'] if row else 0

    # ──────────────────────────────────────────
    # COMPETITION REQUESTS

    def create_competition_request(self, competition_id, user_id, message):
        return self.db.execute(
            "INSERT INTO competition_requests (competition_id,user_id,message) VALUES (%s,%s,%s)",
            (competition_id, user_id, message)
        ) > 0

    def get_competition_requests(self, competition_id):
        return self.db.fetch_all("""
            SELECT cr.*, u.full_name AS user_name, u.department, u.batch_year
            FROM competition_requests cr
            JOIN users u ON cr.user_id=u.id
            WHERE cr.competition_id=%s
            ORDER BY cr.created_at DESC
        """, (competition_id,))

    # ──────────────────────────────────────────
    # CLUB EVENTS

    def get_club_events(self):
        return self.db.fetch_all("""
            SELECT ce.*, c.name AS club_name
            FROM club_events ce
            JOIN clubs c ON ce.club_id=c.id
            ORDER BY ce.event_date ASC, ce.created_at DESC
        """)

    def create_club_event(self, club_id, title, description, event_date, location, organizer_id=None):
        if self.db.execute(
            "INSERT INTO club_events (club_id,title,description,event_date,location,organizer_id) VALUES (%s,%s,%s,%s,%s,%s)",
            (club_id, title, description, event_date, location, organizer_id)
        ) > 0:
            return True
        # Fallback for legacy schemas without the organizer_id column
        return self.db.execute(
            "INSERT INTO club_events (club_id,title,description,event_date,location) VALUES (%s,%s,%s,%s,%s)",
            (club_id, title, description, event_date, location)
        ) > 0

    # ──────────────────────────────────────────
    # CLUBS
    # ──────────────────────────────────────────

    def get_club_membership_status(self, user_id, club_id):
        row = self.db.fetch_one(
            "SELECT status FROM club_members WHERE user_id=%s AND club_id=%s",
            (user_id, club_id)
        )
        return row['status'] if row else None

    def is_club_admin(self, user_id, club_id):
        row = self.db.fetch_one(
            "SELECT id FROM club_admins WHERE user_id=%s AND club_id=%s",
            (user_id, club_id)
        )
        if row:
            return True
        # Global admins can manage all clubs
        user = self.get_user(user_id)
        return bool(user and user.get('is_admin'))

    def request_club_membership(self, user_id, club_id, message=''):
        existing = self.db.fetch_one(
            "SELECT id,status FROM club_members WHERE user_id=%s AND club_id=%s",
            (user_id, club_id)
        )
        if existing:
            if existing['status'] == 'rejected':
                self.db.execute(
                    "UPDATE club_members SET status='pending', request_message=%s, requested_at=NOW() WHERE user_id=%s AND club_id=%s",
                    (message, user_id, club_id)
                )
                return True
            return False
        return self.db.execute(
            "INSERT INTO club_members (user_id,club_id,request_message,status) VALUES (%s,%s,%s,'pending')",
            (user_id, club_id, message)
        ) > 0

    def get_club_membership_requests(self, club_id):
        return self.db.fetch_all("""
            SELECT cm.id, u.full_name AS name, u.department, u.batch_year,
                   cm.request_message AS message, cm.requested_at AS request_date
            FROM club_members cm
            JOIN users u ON cm.user_id=u.id
            WHERE cm.club_id=%s AND cm.status='pending'
            ORDER BY cm.requested_at ASC
        """, (club_id,))

    def approve_club_membership_request(self, request_id, admin_response=''):
        req = self.db.fetch_one(
            "SELECT cm.club_id, cm.user_id, c.name AS club_name FROM club_members cm JOIN clubs c ON cm.club_id=c.id WHERE cm.id=%s",
            (request_id,)
        )
        ok = self.db.execute(
            "UPDATE club_members SET status='approved', responded_at=NOW(), admin_response=%s WHERE id=%s",
            (admin_response, request_id)
        ) > 0
        if ok and req:
            self.db.execute("UPDATE clubs SET members=members+1 WHERE id=%s", (req['club_id'],))
            self.create_notification(
                req['user_id'], 'club_approved',
                f"✅ Your request to join \"{req['club_name']}\" has been approved! Welcome aboard.",
                req['club_id']
            )
        return ok

    def reject_club_membership_request(self, request_id, admin_response=''):
        req = self.db.fetch_one(
            "SELECT cm.user_id, c.name AS club_name FROM club_members cm JOIN clubs c ON cm.club_id=c.id WHERE cm.id=%s",
            (request_id,)
        )
        ok = self.db.execute(
            "UPDATE club_members SET status='rejected', responded_at=NOW(), admin_response=%s WHERE id=%s",
            (admin_response, request_id)
        ) > 0
        if ok and req:
            self.create_notification(
                req['user_id'], 'club_rejected',
                f"❌ Your request to join \"{req['club_name']}\" was not accepted this time.",
                None
            )
        return ok
