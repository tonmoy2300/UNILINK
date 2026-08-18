"""
UniLink Desktop Application
============================
University social platform — Tkinter + MySQL

Run setup first:
    python database/setup_database.py

Then:
    python main.py
"""

import tkinter as tk
from tkinter import ttk, messagebox, filedialog
import os, shutil
from datetime import datetime
import sys

from modules.db_connection import DatabaseConnection
from modules.profile_manager import ProfileManager
from modules.ui_components import (
    RoundedButton, InterestTag, BloodGroupButton,
    ModernEntry, NavigationButton, ProfilePhotoWidget
)


class UniLinkApp:

    def __init__(self, root):
        self.root = root
        self.root.title("UniLink – University Connection Platform")
        self.root.geometry("1200x800")
        self.root.minsize(1000, 700)
        self.root.configure(bg="#F9FAFB")

        # DPI awareness (Windows)
        try:
            from ctypes import windll
            windll.shcore.SetProcessDpiAwareness(1)
        except Exception:
            pass

        self.db = DatabaseConnection()
        self.pm = ProfileManager()

        self.current_user = None
        self.current_user_id = None
        self.session_token = None
        self.selected_interests = set()

        os.makedirs("assets/profile_photos", exist_ok=True)

        try:
            self.pm.activate_all_users()
        except Exception:
            pass

        self._build_shell()
        self.show_login_page()

    # ══════════════════════════════════════════
    #  SHELL (sidebar + content area)
    # ══════════════════════════════════════════

    def _build_shell(self):
        """Create sidebar and content area (hidden until after login)."""
        self.shell = tk.Frame(self.root, bg="#F9FAFB")
        # we pack/forget this to show/hide the whole app

        # ── Sidebar ──────────────────────────
        self.sidebar = tk.Frame(self.shell, bg="#1F2937", width=210)
        self.sidebar.pack(side=tk.LEFT, fill=tk.Y)
        self.sidebar.pack_propagate(False)

        logo_frame = tk.Frame(self.sidebar, bg="#1F2937")
        logo_frame.pack(fill=tk.X, padx=16, pady=(24, 4))
        tk.Label(logo_frame, text="UniLink", font=("Helvetica", 22, "bold"),
                 bg="#1F2937", fg="white").pack(anchor=tk.W)
        tk.Label(logo_frame, text="Connect. Share. Grow.",
                 font=("Helvetica", 9), bg="#1F2937", fg="#9CA3AF").pack(anchor=tk.W)

        tk.Frame(self.sidebar, bg="#374151", height=1).pack(fill=tk.X, padx=16, pady=12)

        nav_frame = tk.Frame(self.sidebar, bg="#1F2937")
        nav_frame.pack(fill=tk.X)

        nav_items = [
            ("Home",     "🏠", self.show_home_page),
            ("Hangout",  "💬", self.show_hangout_page),
            ("Clubs",    "👥", self.show_clubs_page),
            ("Blood",    "🩸", self.show_blood_page),
            ("Compete",  "🏆", self.show_compete_page),
            ("Profile",  "👤", self.show_profile_page),
        ]
        self.nav_buttons = []
        for text, icon, cmd in nav_items:
            btn = NavigationButton(nav_frame, text=text, icon=icon, command=cmd)
            btn.pack(fill=tk.X, padx=10, pady=2)
            self.nav_buttons.append((btn, cmd))

        # User strip at bottom
        bottom = tk.Frame(self.sidebar, bg="#1F2937")
        bottom.pack(side=tk.BOTTOM, fill=tk.X, padx=16, pady=16)
        tk.Frame(bottom, bg="#374151", height=1).pack(fill=tk.X, pady=(0, 10))
        self.lbl_name = tk.Label(bottom, text="", font=("Helvetica", 11, "bold"),
                                 bg="#1F2937", fg="white", anchor=tk.W)
        self.lbl_name.pack(fill=tk.X)
        self.lbl_dept = tk.Label(bottom, text="", font=("Helvetica", 9),
                                 bg="#1F2937", fg="#9CA3AF", anchor=tk.W)
        self.lbl_dept.pack(fill=tk.X, pady=(2, 10))

        # Notification bell row
        notif_row = tk.Frame(bottom, bg="#1F2937")
        notif_row.pack(fill=tk.X, pady=(0, 8))
        self.notif_bell = tk.Label(notif_row, text="🔔  Notifications",
                                   font=("Helvetica", 10, "bold"), bg="#1F2937",
                                   fg="#D1D5DB", cursor="hand2")
        self.notif_bell.pack(side=tk.LEFT)
        self.notif_badge = tk.Label(notif_row, text="", font=("Helvetica", 8, "bold"),
                                    bg="#EF4444", fg="white", padx=5, pady=1)
        self.notif_badge.pack(side=tk.LEFT, padx=(6, 0))
        self.notif_bell.bind("<Button-1>", lambda e: self._show_notifications())
        self.notif_badge.bind("<Button-1>", lambda e: self._show_notifications())

        self.logout_btn = RoundedButton(bottom, text="Logout", bg_color="#EF4444",
                                        fg_color="white", command=self.logout,
                                        width=170, height=36)
        self.logout_btn.pack(fill=tk.X)

        # ── Content area ─────────────────────
        self.content_frame = tk.Frame(self.shell, bg="#F9FAFB")
        self.content_frame.pack(side=tk.LEFT, fill=tk.BOTH, expand=True,
                                padx=24, pady=20)

    def _show_shell(self):
        self.shell.pack(fill=tk.BOTH, expand=True)

    def _hide_shell(self):
        self.shell.pack_forget()

    def _clear_content(self):
        for w in self.content_frame.winfo_children():
            w.destroy()

    def _clear_root_extras(self):
        """Remove any login/register frames floating on root."""
        for w in self.root.winfo_children():
            if w is not self.shell:
                w.destroy()

    def _set_active_nav(self, cmd):
        for btn, c in self.nav_buttons:
            btn.set_selected(c == cmd)

    def _update_sidebar_user(self):
        if self.current_user:
            self.lbl_name.config(text=self.current_user.get("full_name", ""))
            dept = self.current_user.get("department", "")
            year = self.current_user.get("batch_year", "")
            self.lbl_dept.config(text=f"{dept}  {year}".strip())
        self._refresh_notif_badge()

    def _refresh_notif_badge(self):
        if not self.current_user_id:
            self.notif_badge.config(text="")
            return
        try:
            count = self.pm.get_unread_notification_count(self.current_user_id)
            if count > 0:
                self.notif_badge.config(text=f" {count} ")
            else:
                self.notif_badge.config(text="")
        except Exception:
            self.notif_badge.config(text="")

    # ══════════════════════════════════════════
    #  LOGIN / REGISTER
    # ══════════════════════════════════════════

    def show_login_page(self):
        self._hide_shell()
        self._clear_root_extras()

        outer = tk.Frame(self.root, bg="#F9FAFB")
        outer.pack(expand=True, fill=tk.BOTH)

        center = tk.Frame(outer, bg="#F9FAFB")
        center.place(relx=0.5, rely=0.5, anchor=tk.CENTER)

        tk.Label(center, text="Welcome to UniLink",
                 font=("Helvetica", 30, "bold"), bg="#F9FAFB", fg="#1F2937"
                 ).pack(pady=(0, 6))
        tk.Label(center, text="Connect with your university community",
                 font=("Helvetica", 13), bg="#F9FAFB", fg="#6B7280").pack(pady=(0, 32))

        card = tk.Frame(center, bg="white", padx=40, pady=36,
                        highlightbackground="#E5E7EB", highlightthickness=1)
        card.pack()

        tk.Label(card, text="Username or Email", font=("Helvetica", 11, "bold"),
                 bg="white", fg="#374151", anchor=tk.W).pack(fill=tk.X, pady=(0, 4))
        self.login_email = ModernEntry(card, placeholder="Enter your username or email")
        self.login_email.pack(fill=tk.X, pady=(0, 18))

        tk.Label(card, text="Password", font=("Helvetica", 11, "bold"),
                 bg="white", fg="#374151", anchor=tk.W).pack(fill=tk.X, pady=(0, 4))
        self.login_password = ModernEntry(card, placeholder="Enter your password", show="*")
        self.login_password.pack(fill=tk.X, pady=(0, 24))

        RoundedButton(card, text="Login", command=self._do_login,
                      width=320, height=44, bg_color="#4F46E5").pack(pady=(0, 18))

        row = tk.Frame(card, bg="white")
        row.pack()
        tk.Label(row, text="Don't have an account? ", font=("Helvetica", 10),
                 bg="white", fg="#6B7280").pack(side=tk.LEFT)
        lnk = tk.Label(row, text="Register here", font=("Helvetica", 10, "bold"),
                       bg="white", fg="#4F46E5", cursor="hand2")
        lnk.pack(side=tk.LEFT)
        lnk.bind("<Button-1>", lambda e: self.show_register_page())

        # demo hint
        hint = tk.Frame(center, bg="#F9FAFB")
        hint.pack(pady=(20, 0))
        tk.Label(hint, text="Demo accounts:", font=("Helvetica", 10, "bold"),
                 bg="#F9FAFB", fg="#374151").pack(anchor=tk.W)
        tk.Label(hint,
                 text="alice.johnson@university.edu  →  admin123  (Admin)\n"
                      "bob.smith@university.edu       →  password123",
                 font=("Helvetica", 9), bg="#F9FAFB", fg="#6B7280", justify=tk.LEFT
                 ).pack(anchor=tk.W)

        self.root.bind("<Return>", lambda e: self._do_login())

    def show_register_page(self):
        self._hide_shell()
        self._clear_root_extras()

        outer = tk.Frame(self.root, bg="#F9FAFB")
        outer.pack(expand=True, fill=tk.BOTH)

        center = tk.Frame(outer, bg="#F9FAFB")
        center.place(relx=0.5, rely=0.5, anchor=tk.CENTER)

        tk.Label(center, text="Join UniLink", font=("Helvetica", 28, "bold"),
                 bg="#F9FAFB", fg="#1F2937").pack(pady=(0, 6))
        tk.Label(center, text="Create your university profile",
                 font=("Helvetica", 13), bg="#F9FAFB", fg="#6B7280").pack(pady=(0, 24))

        card = tk.Frame(center, bg="white", padx=36, pady=30,
                        highlightbackground="#E5E7EB", highlightthickness=1)
        card.pack()

        canvas = tk.Canvas(card, bg="white", highlightthickness=0, width=380, height=460)
        sb = ttk.Scrollbar(card, orient="vertical", command=canvas.yview)
        sf = tk.Frame(canvas, bg="white", width=360)
        sf.bind("<Configure>", lambda e: canvas.configure(scrollregion=canvas.bbox("all")))
        canvas.create_window((0, 0), window=sf, anchor="nw")
        canvas.configure(yscrollcommand=sb.set)
        canvas.pack(side=tk.LEFT, fill=tk.BOTH, expand=True)
        sb.pack(side=tk.RIGHT, fill=tk.Y)
        canvas.bind("<MouseWheel>", lambda e: canvas.yview_scroll(int(-1*(e.delta/120)), "units"))

        def lbl(parent, txt):
            tk.Label(parent, text=txt, font=("Helvetica", 11, "bold"),
                     bg="white", fg="#374151", anchor=tk.W).pack(fill=tk.X, pady=(10, 3))

        lbl(sf, "Full Name")
        self._reg_name = ModernEntry(sf, placeholder="Your full name")
        self._reg_name.pack(fill=tk.X, pady=(0, 4))

        lbl(sf, "Username")
        self._reg_user = ModernEntry(sf, placeholder="Choose a username")
        self._reg_user.pack(fill=tk.X, pady=(0, 4))

        lbl(sf, "Email")
        self._reg_email = ModernEntry(sf, placeholder="University email")
        self._reg_email.pack(fill=tk.X, pady=(0, 4))

        lbl(sf, "Phone (optional)")
        self._reg_phone = ModernEntry(sf, placeholder="Phone number")
        self._reg_phone.pack(fill=tk.X, pady=(0, 4))

        lbl(sf, "Password")
        self._reg_pw = ModernEntry(sf, placeholder="Create a password", show="*")
        self._reg_pw.pack(fill=tk.X, pady=(0, 4))

        lbl(sf, "Department")
        self._reg_dept_var = tk.StringVar()
        dept_box = ttk.Combobox(sf, textvariable=self._reg_dept_var, state="readonly",
                                font=("Helvetica", 11),
                                values=["Computer Science", "Mechanical Engineering",
                                        "Business Administration", "Biology", "Chemistry",
                                        "Physics", "Fine Arts", "Economics", "Other"])
        dept_box.pack(fill=tk.X, pady=(0, 4))

        lbl(sf, "Batch Year")
        self._reg_batch_var = tk.StringVar()
        ttk.Combobox(sf, textvariable=self._reg_batch_var, state="readonly",
                     font=("Helvetica", 11),
                     values=[str(y) for y in range(2020, 2027)]
                     ).pack(fill=tk.X, pady=(0, 4))

        lbl(sf, "Gender")
        self._reg_gender_var = tk.StringVar()
        ttk.Combobox(sf, textvariable=self._reg_gender_var, state="readonly",
                     font=("Helvetica", 11),
                     values=["Male", "Female", "Other"]
                     ).pack(fill=tk.X, pady=(0, 4))

        lbl(sf, "Blood Group")
        self._reg_blood_var = tk.StringVar()
        ttk.Combobox(sf, textvariable=self._reg_blood_var, state="readonly",
                     font=("Helvetica", 11),
                     values=["A+", "A-", "B+", "B-", "AB+", "AB-", "O+", "O-"]
                     ).pack(fill=tk.X, pady=(0, 12))

        RoundedButton(sf, text="Create Account", command=self._do_register,
                      width=360, height=44, bg_color="#4F46E5").pack(pady=(16, 10))

        row = tk.Frame(sf, bg="white")
        row.pack(pady=(4, 20))
        tk.Label(row, text="Already have an account? ", font=("Helvetica", 10),
                 bg="white", fg="#6B7280").pack(side=tk.LEFT)
        lnk = tk.Label(row, text="Login here", font=("Helvetica", 10, "bold"),
                       bg="white", fg="#4F46E5", cursor="hand2")
        lnk.pack(side=tk.LEFT)
        lnk.bind("<Button-1>", lambda e: self.show_login_page())

    def _do_login(self):
        login = self.login_email.get().strip()
        pw    = self.login_password.get().strip()
        if not login or not pw:
            messagebox.showerror("Error", "Please fill in all fields.", parent=self.root)
            return
        user = self.pm.authenticate_user(login, pw)
        if user:
            self.current_user = user
            self.current_user_id = user['id']
            self.session_token = self.pm.create_session(user['id'])
            self._clear_root_extras()
            self._show_shell()
            self._update_sidebar_user()
            self.selected_interests = set(self.pm.get_user_interests(self.current_user_id))
            self._start_notif_refresh()
            self.show_home_page()
            messagebox.showinfo("Welcome", f"Welcome back, {user['full_name']}!", parent=self.root)
        else:
            messagebox.showerror("Login Failed",
                                 "Wrong email/username or password.\n\n"
                                 "Try: alice.johnson@university.edu / admin123",
                                 parent=self.root)

    def _do_register(self):
        data = {
            'name':     self._reg_name.get().strip(),
            'username': self._reg_user.get().strip(),
            'email':    self._reg_email.get().strip(),
            'phone':    self._reg_phone.get().strip(),
            'password': self._reg_pw.get().strip(),
            'dept':     self._reg_dept_var.get(),
            'batch':    self._reg_batch_var.get(),
            'gender':   self._reg_gender_var.get(),
            'blood':    self._reg_blood_var.get(),
        }
        required = [('name','Full Name'), ('username','Username'),
                    ('email','Email'), ('dept','Department')]
        for key, label in required:
            if not data[key]:
                messagebox.showerror("Error", f"Please fill in {label}.", parent=self.root)
                return
        if '@' not in data['email']:
            messagebox.showerror("Error", "Invalid email address.", parent=self.root)
            return
        uid = self.pm.register_user(data)
        if uid:
            messagebox.showinfo("Success", "Account created! You can now log in.", parent=self.root)
            self.show_login_page()
        else:
            messagebox.showerror("Error", "Registration failed. Email or username may already exist.", parent=self.root)

    def logout(self):
        if self.session_token:
            self.pm.logout_user(self.session_token)
        self.current_user = None
        self.current_user_id = None
        self.session_token = None
        self.selected_interests = set()
        self._hide_shell()
        self._clear_content()
        self.show_login_page()

    # ══════════════════════════════════════════
    #  SHARED HELPERS
    # ══════════════════════════════════════════

    def _start_notif_refresh(self):
        """Periodically refresh notification badge every 30 seconds."""
        self._refresh_notif_badge()
        if self.current_user_id:
            self.root.after(30000, self._start_notif_refresh)

    def _scrollable(self, parent):
        """Return (canvas, scroll_frame). Remember to pack canvas+scrollbar."""
        canvas = tk.Canvas(parent, bg="#F9FAFB", highlightthickness=0)
        sb = ttk.Scrollbar(parent, orient="vertical", command=canvas.yview)
        sf = tk.Frame(canvas, bg="#F9FAFB")
        sf.bind("<Configure>", lambda e: canvas.configure(scrollregion=canvas.bbox("all")))
        canvas.create_window((0, 0), window=sf, anchor="nw")
        canvas.configure(yscrollcommand=sb.set)
        canvas.bind_all("<MouseWheel>",
                        lambda e: canvas.yview_scroll(int(-1*(e.delta/120)), "units"))
        canvas.pack(side=tk.LEFT, fill=tk.BOTH, expand=True)
        sb.pack(side=tk.RIGHT, fill=tk.Y)
        return canvas, sf

    def _page_title(self, text):
        f = tk.Frame(self.content_frame, bg="#F9FAFB")
        f.pack(fill=tk.X, pady=(0, 18))
        tk.Label(f, text=text, font=("Helvetica", 24, "bold"),
                 bg="#F9FAFB", fg="#1F2937").pack(side=tk.LEFT)
        return f

    def _empty_msg(self, text):
        tk.Label(self.content_frame, text=text, font=("Helvetica", 13),
                 bg="#F9FAFB", fg="#6B7280").pack(expand=True)

    # ══════════════════════════════════════════
    #  NOTIFICATIONS
    # ══════════════════════════════════════════

    def _show_notifications(self):
        self._refresh_notif_badge()
        dlg = tk.Toplevel(self.root)
        dlg.title("Notifications")
        dlg.geometry("560x500")
        dlg.transient(self.root)
        dlg.grab_set()

        hdr = tk.Frame(dlg, bg="#F9FAFB", padx=18, pady=12)
        hdr.pack(fill=tk.X)
        tk.Label(hdr, text="🔔  Notifications", font=("Helvetica", 15, "bold"),
                 bg="#F9FAFB", fg="#1F2937").pack(side=tk.LEFT)
        def mark_all():
            self.pm.mark_all_notifications_read(self.current_user_id)
            self._refresh_notif_badge()
            dlg.destroy()
            self._show_notifications()
        tk.Button(hdr, text="Mark all read", command=mark_all,
                  font=("Helvetica", 9), relief=tk.FLAT,
                  bg="#E5E7EB", fg="#374151", padx=8, pady=3).pack(side=tk.RIGHT)

        tk.Frame(dlg, bg="#E5E7EB", height=1).pack(fill=tk.X)

        cv = tk.Canvas(dlg, bg="#F9FAFB", highlightthickness=0)
        sb = ttk.Scrollbar(dlg, orient="vertical", command=cv.yview)
        sf = tk.Frame(cv, bg="#F9FAFB")
        sf.bind("<Configure>", lambda e: cv.configure(scrollregion=cv.bbox("all")))
        cv.create_window((0, 0), window=sf, anchor="nw")
        cv.configure(yscrollcommand=sb.set)
        cv.pack(side=tk.LEFT, fill=tk.BOTH, expand=True)
        sb.pack(side=tk.RIGHT, fill=tk.Y)
        cv.bind_all("<MouseWheel>", lambda e: cv.yview_scroll(int(-1*(e.delta/120)), "units"))

        notifs = self.pm.get_notifications(self.current_user_id)
        if not notifs:
            tk.Label(sf, text="No notifications yet.", font=("Helvetica", 12),
                     bg="#F9FAFB", fg="#6B7280").pack(pady=40)
        else:
            for n in notifs:
                bg = "white" if n.get('is_read') else "#EEF2FF"
                border = "#E5E7EB" if n.get('is_read') else "#6366F1"
                nf = tk.Frame(sf, bg=bg, padx=14, pady=10,
                              highlightbackground=border, highlightthickness=1)
                nf.pack(fill=tk.X, padx=12, pady=4)
                tk.Label(nf, text=n['message'], font=("Helvetica", 10),
                         bg=bg, fg="#1F2937", wraplength=480, justify=tk.LEFT,
                         anchor=tk.W).pack(fill=tk.X)
                ts = str(n.get('created_at', ''))[:16]
                tk.Label(nf, text=ts, font=("Helvetica", 8),
                         bg=bg, fg="#9CA3AF").pack(anchor=tk.E)
                if not n.get('is_read'):
                    def mark_one(nid=n['id']):
                        self.pm.mark_notification_read(nid)
                        self._refresh_notif_badge()
                        dlg.destroy()
                        self._show_notifications()
                    tk.Label(nf, text="Mark read ✓", font=("Helvetica", 8),
                             bg=bg, fg="#4F46E5", cursor="hand2").pack(anchor=tk.E)
                    nf.bind("<Button-1>", lambda e, f=mark_one: f())

        tk.Button(dlg, text="Close", command=dlg.destroy,
                  font=("Helvetica", 10), pady=6, padx=20).pack(pady=10)

    # ══════════════════════════════════════════
    #  HOME PAGE
    # ══════════════════════════════════════════

    def show_home_page(self):
        self._clear_content()
        self._set_active_nav(self.show_home_page)

        hdr = self._page_title("🏠 University News & Events")
        RoundedButton(hdr, text="＋ Create Post", command=self._create_post_dialog,
                      width=130, height=36, bg_color="#4F46E5").pack(side=tk.RIGHT)

        # Show club events first
        events = self.pm.get_club_events()
        if events:
            ev_frame = tk.Frame(self.content_frame, bg="#F9FAFB")
            ev_frame.pack(fill=tk.X, pady=(0, 18))
            tk.Label(ev_frame, text="Upcoming Club Events",
                     font=("Helvetica", 12, "bold"), bg="#F9FAFB", fg="#111827").pack(anchor=tk.W)
            for ev in events:
                ev_card = tk.Frame(ev_frame, bg="white", padx=14, pady=10,
                                   highlightbackground="#E5E7EB", highlightthickness=1)
                ev_card.pack(fill=tk.X, pady=6)
                tk.Label(ev_card, text=f"{ev['title']} — {ev['club_name']}",
                         font=("Helvetica", 11, "bold"), bg="white", fg="#1F2937").pack(anchor=tk.W)
                tk.Label(ev_card, text=f"{ev.get('description','')}",
                         font=("Helvetica", 10), bg="white", fg="#374151",
                         wraplength=740, justify=tk.LEFT).pack(anchor=tk.W, pady=(4, 6))
                info = f"{ev.get('event_date','TBA')} · {ev.get('location','Online / campus')}"
                tk.Label(ev_card, text=info, font=("Helvetica", 9), bg="white", fg="#6B7280").pack(anchor=tk.W)

        conn = self.db.get_connection()
        cursor = conn.cursor(dictionary=True)
        try:
            cursor.execute("""
                SELECT hp.*, u.full_name, u.department, u.batch_year
                FROM home_posts hp
                JOIN users u ON hp.user_id=u.id
                ORDER BY hp.created_at DESC
            """)
            posts = cursor.fetchall()
        except Exception as e:
            print(f"[home_page] {e}")
            posts = []
        finally:
            cursor.close()

        if not posts:
            self._empty_msg("No posts yet. Be the first to share something!")
            return

        _, sf = self._scrollable(self.content_frame)
        for post in posts:
            self._post_card(sf, post).pack(fill=tk.X, pady=8)

    def _post_card(self, parent, post):
        card = tk.Frame(parent, bg="white", padx=16, pady=12,
                        highlightbackground="#E5E7EB", highlightthickness=1)
        # header
        hdr = tk.Frame(card, bg="white")
        hdr.pack(fill=tk.X, pady=(0, 8))
        dept_str = f"{post.get('department','')} '{str(post.get('batch_year',''))[-2:]}"
        tk.Label(hdr, text=f"  {post['full_name']}  •  {dept_str}",
                 font=("Helvetica", 10, "bold"), bg="white", fg="#1F2937").pack(side=tk.LEFT)
        ts = post.get('created_at')
        if ts:
            tk.Label(hdr, text=str(ts)[:16], font=("Helvetica", 8),
                     bg="white", fg="#9CA3AF").pack(side=tk.RIGHT)

        # Delete button for own posts or admin
        is_own = (post.get('user_id') == self.current_user_id)
        is_admin = self.current_user and self.current_user.get('is_admin')
        if is_own or is_admin:
            del_lbl = tk.Label(hdr, text="🗑", font=("Helvetica", 10),
                               bg="white", fg="#EF4444", cursor="hand2")
            del_lbl.pack(side=tk.RIGHT, padx=(0, 8))
            del_lbl.bind("<Button-1>", lambda e, p=post: self._delete_post(p))

        # content
        tk.Label(card, text=post['content'], font=("Helvetica", 11),
                 bg="white", fg="#374151", wraplength=560, justify=tk.LEFT,
                 anchor=tk.W).pack(fill=tk.X, pady=(0, 12))
        # actions
        act = tk.Frame(card, bg="white")
        act.pack(fill=tk.X)
        liked = self.pm.has_liked_post(self.current_user_id, post['id'])
        like_txt = "❤️  Liked" if liked else "🤍  Like"
        like_col = "#DC2626" if liked else "#6B7280"
        like_lbl = tk.Label(act, text=like_txt, font=("Helvetica", 10, "bold"),
                            bg="white", fg=like_col, cursor="hand2")
        like_lbl.pack(side=tk.LEFT, padx=(0, 20))
        like_lbl.bind("<Button-1>", lambda e, p=post: self._toggle_like(p))

        cmt_lbl = tk.Label(act, text="💬  Comment", font=("Helvetica", 10, "bold"),
                           bg="white", fg="#6B7280", cursor="hand2")
        cmt_lbl.pack(side=tk.LEFT)
        cmt_lbl.bind("<Button-1>", lambda e, p=post: self._comments_dialog(p))

        tk.Label(act, text=f"👍 {post.get('likes',0)}  💬 {post.get('comments',0)}",
                 font=("Helvetica", 9), bg="white", fg="#9CA3AF").pack(side=tk.RIGHT)
        return card

    def _delete_post(self, post):
        if messagebox.askyesno("Delete Post", "Are you sure you want to delete this post?",
                               parent=self.root):
            if self.pm.delete_post(self.current_user_id, post['id']):
                self.show_home_page()
            else:
                messagebox.showerror("Error", "Could not delete post.", parent=self.root)

    def _create_post_dialog(self):
        dlg = tk.Toplevel(self.root)
        dlg.title("Create Post")
        dlg.geometry("520x300")
        dlg.transient(self.root)
        dlg.grab_set()
        tk.Label(dlg, text="Share something with your community",
                 font=("Helvetica", 14, "bold"), pady=16).pack()
        ta = tk.Text(dlg, height=7, font=("Helvetica", 11), wrap=tk.WORD, padx=10, pady=10)
        ta.pack(fill=tk.BOTH, expand=True, padx=20)
        ta.focus()
        bf = tk.Frame(dlg, pady=14)
        bf.pack()
        def post():
            content = ta.get("1.0", tk.END).strip()
            if not content:
                messagebox.showwarning("Empty", "Write something first!", parent=dlg)
                return
            if self.pm.create_post(self.current_user_id, content):
                dlg.destroy()
                self.show_home_page()
            else:
                messagebox.showerror("Error", "Failed to post.", parent=dlg)
        tk.Button(bf, text="Cancel", command=dlg.destroy, width=10).pack(side=tk.LEFT, padx=8)
        tk.Button(bf, text="Post", command=post, bg="#4F46E5", fg="white",
                  width=10, relief=tk.FLAT).pack(side=tk.LEFT, padx=8)

    def _toggle_like(self, post):
        if self.pm.has_liked_post(self.current_user_id, post['id']):
            self.pm.unlike_post(self.current_user_id, post['id'])
        else:
            self.pm.like_post(self.current_user_id, post['id'])
        self.show_home_page()

    def _comments_dialog(self, post):
        dlg = tk.Toplevel(self.root)
        dlg.title(f"Comments – {post['full_name']}'s post")
        dlg.geometry("620x520")
        dlg.transient(self.root)
        dlg.grab_set()

        top = tk.Frame(dlg, bg="#F9FAFB")
        top.pack(fill=tk.BOTH, expand=True, padx=18, pady=16)

        cv = tk.Canvas(top, bg="#F9FAFB", highlightthickness=0)
        sb = ttk.Scrollbar(top, orient="vertical", command=cv.yview)
        sf = tk.Frame(cv, bg="#F9FAFB")
        sf.bind("<Configure>", lambda e: cv.configure(scrollregion=cv.bbox("all")))
        cv.create_window((0, 0), window=sf, anchor="nw")
        cv.configure(yscrollcommand=sb.set)
        cv.pack(side=tk.LEFT, fill=tk.BOTH, expand=True)
        sb.pack(side=tk.RIGHT, fill=tk.Y)

        cmts = self.pm.get_post_comments(post['id'])
        if cmts:
            for c in cmts:
                cf = tk.Frame(sf, bg="white", padx=10, pady=8,
                              highlightbackground="#E5E7EB", highlightthickness=1)
                cf.pack(fill=tk.X, pady=4)
                tk.Label(cf, text=f"{c['user_name']} • {c['user_dept']}",
                         font=("Helvetica", 9, "bold"), bg="white", fg="#1F2937").pack(anchor=tk.W)
                tk.Label(cf, text=c['comment_text'], font=("Helvetica", 10),
                         bg="white", fg="#374151", wraplength=450, justify=tk.LEFT
                         ).pack(anchor=tk.W, pady=(2, 0))
        else:
            tk.Label(sf, text="No comments yet.", font=("Helvetica", 11),
                     bg="#F9FAFB", fg="#6B7280").pack(pady=20)

        bottom = tk.Frame(dlg, bg="#F8F9FA", padx=18, pady=12)
        bottom.pack(fill=tk.X, side=tk.BOTTOM)
        ta = tk.Text(bottom, height=3, font=("Helvetica", 10), wrap=tk.WORD, padx=8, pady=6)
        ta.pack(fill=tk.X, pady=(0, 8))
        def add_comment():
            txt = ta.get("1.0", tk.END).strip()
            if not txt:
                return
            if self.pm.add_comment(self.current_user_id, post['id'], txt):
                dlg.destroy()
                self._comments_dialog(post)
            else:
                messagebox.showerror("Error", "Could not add comment.", parent=dlg)
        tk.Button(bottom, text="Add Comment", command=add_comment,
                  bg="#4F46E5", fg="white", relief=tk.FLAT).pack(anchor=tk.E)

    # ══════════════════════════════════════════
    #  HANGOUT PAGE
    # ══════════════════════════════════════════

    def show_hangout_page(self):
        self._clear_content()
        self._set_active_nav(self.show_hangout_page)

        hdr = self._page_title("💬 Hangout – Study, Coffee & More")
        RoundedButton(hdr, text="＋ Post Hangout", command=self._post_hangout_dialog,
                      width=140, height=36, bg_color="#4F46E5").pack(side=tk.RIGHT)

        conn = self.db.get_connection()
        cursor = conn.cursor(dictionary=True)
        try:
            cursor.execute("""
                SELECT ho.*, u.full_name, u.department, u.batch_year
                FROM hangout_offers ho
                JOIN users u ON ho.user_id = u.id
                ORDER BY ho.created_at DESC
                LIMIT 100
            """)
            offers = cursor.fetchall()
        except Exception as e:
            print(f"[hangout] {e}")
            offers = []
        finally:
            cursor.close()

        if not offers:
            self._empty_msg("No hangout posts yet. Create one!")
            return

        _, sf = self._scrollable(self.content_frame)
        for offer in offers:
            self._hangout_post_card(sf, offer).pack(fill=tk.X, pady=8)

    def _hangout_post_card(self, parent, offer):
        card = tk.Frame(parent, bg="white", padx=16, pady=14,
                        highlightbackground="#E5E7EB", highlightthickness=1)

        # Header row
        hdr = tk.Frame(card, bg="white")
        hdr.pack(fill=tk.X, pady=(0, 6))

        cat_colors = {
            "Study": ("#4F46E5", "#EEF2FF"),
            "Coffee": ("#92400E", "#FEF3C7"),
            "Group Study": ("#065F46", "#D1FAE5"),
            "Project": ("#1E40AF", "#DBEAFE"),
            "Casual": ("#9D174D", "#FCE7F3"),
        }
        cat = offer.get('category', 'Hangout')
        fg, bg2 = cat_colors.get(cat, ("#374151", "#F3F4F6"))
        tk.Label(hdr, text=f"  {cat}  ", font=("Helvetica", 8, "bold"),
                 bg=bg2, fg=fg, padx=4, pady=2).pack(side=tk.LEFT)
        ts = offer.get('created_at')
        if ts:
            tk.Label(hdr, text=str(ts)[:16], font=("Helvetica", 8),
                     bg="white", fg="#9CA3AF").pack(side=tk.RIGHT)

        is_own = (offer.get('user_id') == self.current_user_id)
        is_admin = self.current_user and self.current_user.get('is_admin')
        if is_own or is_admin:
            del_lbl = tk.Label(hdr, text="🗑", font=("Helvetica", 10),
                               bg="white", fg="#EF4444", cursor="hand2")
            del_lbl.pack(side=tk.RIGHT, padx=(0, 8))
            del_lbl.bind("<Button-1>", lambda e, o=offer: self._delete_hangout(o))

        # Title & location
        tk.Label(card, text=offer['title'], font=("Helvetica", 13, "bold"),
                 bg="white", fg="#111827").pack(anchor=tk.W, pady=(4, 2))
        loc = offer.get('location', '')
        if loc:
            tk.Label(card, text=f"📍 {loc}", font=("Helvetica", 9),
                     bg="white", fg="#6B7280").pack(anchor=tk.W, pady=(0, 4))

        # Description
        tk.Label(card, text=offer['description'], font=("Helvetica", 11),
                 bg="white", fg="#374151", wraplength=580, justify=tk.LEFT).pack(anchor=tk.W, pady=(0, 8))

        # Footer
        foot = tk.Frame(card, bg="white")
        foot.pack(fill=tk.X)
        dept = f"{offer.get('department', '')} '{str(offer.get('batch_year', ''))[-2:]}"
        tk.Label(foot, text=f"👤 {offer['full_name']}  •  {dept}",
                 font=("Helvetica", 9), bg="white", fg="#4B5563").pack(side=tk.LEFT)

        interest_count = self.pm.get_hangout_interest_count(offer['id'])
        tk.Label(foot, text=f"🙋 {interest_count} interested",
                 font=("Helvetica", 9, "bold"), bg="white", fg="#0F766E").pack(side=tk.LEFT, padx=(14, 0))

        if not is_own:
            RoundedButton(foot, text="Interested", bg_color="#10B981", fg_color="white",
                          command=lambda o=offer: self._hangout_interest_dialog(o),
                          width=110, height=30).pack(side=tk.RIGHT)
        else:
            tk.Label(foot, text="(Your post)", font=("Helvetica", 9, "italic"),
                     bg="white", fg="#9CA3AF").pack(side=tk.RIGHT)
        return card

    def _delete_hangout(self, offer):
        if messagebox.askyesno("Delete Hangout", "Delete this hangout post?", parent=self.root):
            if self.pm.delete_hangout_offer(self.current_user_id, offer['id']):
                self.show_hangout_page()
            else:
                messagebox.showerror("Error", "Could not delete.", parent=self.root)

    def _delete_blood_request(self, request):
        if messagebox.askyesno("Delete Blood Request", "Delete this blood request?", parent=self.root):
            if self.pm.delete_blood_request(self.current_user_id, request['id']):
                self.show_blood_page()
            else:
                messagebox.showerror("Error", "Could not delete blood request.", parent=self.root)

    def _delete_competition(self, competition):
        if messagebox.askyesno("Delete Competition", "Delete this competition post?", parent=self.root):
            if self.pm.delete_competition(self.current_user_id, competition['id']):
                self.show_compete_page()
            else:
                messagebox.showerror("Error", "Could not delete competition.", parent=self.root)

    def _delete_club_event(self, event):
        if messagebox.askyesno("Delete Club Event", "Delete this club event?", parent=self.root):
            if self.pm.delete_club_event(self.current_user_id, event['id']):
                self.show_clubs_page()
            else:
                messagebox.showerror("Error", "Could not delete club event.", parent=self.root)

    def _delete_club(self, club):
        if messagebox.askyesno("Delete Club", f"Delete the club '{club.get('name', '')}'?", parent=self.root):
            if self.pm.delete_club(self.current_user_id, club['id']):
                self.show_clubs_page()
            else:
                messagebox.showerror("Error", "Could not delete the club.", parent=self.root)

    def _hangout_action(self, offer, response, message=None):
        self.pm.record_hangout_response(offer['id'], self.current_user_id, response, message)
        self.show_hangout_page()

    def _hangout_interest_dialog(self, offer):
        dlg = tk.Toplevel(self.root)
        dlg.title("Say something to the organizer")
        dlg.geometry("520x320")
        dlg.transient(self.root)
        dlg.grab_set()
        tk.Label(dlg, text="Send a quick note to the organizer:",
                 font=("Helvetica", 14, "bold"), pady=14).pack()
        ta = tk.Text(dlg, height=8, font=("Helvetica", 11), wrap=tk.WORD, padx=10, pady=8)
        ta.pack(fill=tk.BOTH, expand=True, padx=20)
        ta.focus()
        bf = tk.Frame(dlg, pady=12)
        bf.pack()
        def send():
            txt = ta.get("1.0", tk.END).strip()
            self._hangout_action(offer, 'interested', txt or None)
            dlg.destroy()
        tk.Button(bf, text="Cancel", command=dlg.destroy, width=10).pack(side=tk.LEFT, padx=8)
        tk.Button(bf, text="Send", command=send, bg="#4F46E5", fg="white",
                  width=10, relief=tk.FLAT).pack(side=tk.LEFT, padx=8)

    def _post_hangout_dialog(self):
        dlg = tk.Toplevel(self.root)
        dlg.title("Post a Hangout")
        dlg.geometry("560x500")
        dlg.transient(self.root)
        dlg.grab_set()
        tk.Label(dlg, text="Create a hangout post", font=("Helvetica", 16, "bold"), pady=16).pack()
        f = tk.Frame(dlg, padx=24)
        f.pack(fill=tk.X)

        tk.Label(f, text="Title", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(6,2))
        title_entry = tk.Entry(f, font=("Helvetica", 11))
        title_entry.pack(fill=tk.X)

        tk.Label(f, text="Category", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        cat_var = tk.StringVar(value="Study")
        ttk.Combobox(f, textvariable=cat_var, state="readonly",
                     values=["Study", "Coffee", "Group Study", "Project", "Casual"],
                     font=("Helvetica", 11)).pack(fill=tk.X)

        tk.Label(f, text="Location", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        location_entry = tk.Entry(f, font=("Helvetica", 11))
        location_entry.pack(fill=tk.X)

        tk.Label(f, text="Description", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        desc_text = tk.Text(f, height=7, font=("Helvetica", 11), wrap=tk.WORD, padx=8, pady=6)
        desc_text.pack(fill=tk.BOTH, expand=True)

        bf = tk.Frame(dlg, pady=16)
        bf.pack()
        def submit():
            title = title_entry.get().strip()
            desc = desc_text.get("1.0", tk.END).strip()
            if not title or not desc:
                messagebox.showwarning("Required", "Please enter a title and description.", parent=dlg)
                return
            if self.pm.create_hangout_offer(self.current_user_id, title, desc,
                                            cat_var.get(), location_entry.get().strip(), None):
                dlg.destroy()
                self.show_hangout_page()
                messagebox.showinfo("Posted", "Hangout post created! It's now visible to everyone.", parent=self.root)
            else:
                messagebox.showerror("Error", "Could not create hangout post.", parent=dlg)
        tk.Button(bf, text="Cancel", command=dlg.destroy, width=10).pack(side=tk.LEFT, padx=8)
        tk.Button(bf, text="Post", command=submit, bg="#4F46E5", fg="white",
                  width=10, relief=tk.FLAT).pack(side=tk.LEFT, padx=8)

    # ══════════════════════════════════════════
    #  CLUBS PAGE
    # ══════════════════════════════════════════

    def show_clubs_page(self):
        self._clear_content()
        self._set_active_nav(self.show_clubs_page)
        hdr = self._page_title("👥 University Clubs")
        RoundedButton(hdr, text="＋ Post Club Event", command=self._post_club_event_dialog,
                      width=160, height=36, bg_color="#4F46E5").pack(side=tk.RIGHT)

        conn = self.db.get_connection()
        cursor = conn.cursor(dictionary=True)
        try:
            cursor.execute("SELECT * FROM clubs ORDER BY members DESC")
            clubs = cursor.fetchall()
            # Fetch all club events
            cursor.execute("""
                SELECT ce.*, c.name AS club_name
                FROM club_events ce JOIN clubs c ON ce.club_id=c.id
                ORDER BY ce.event_date ASC, ce.created_at DESC
            """)
            all_events = cursor.fetchall()
        except Exception as e:
            print(f"[clubs] {e}")
            clubs = []
            all_events = []
        finally:
            cursor.close()

        # Group events by club_id
        events_by_club = {}
        for ev in all_events:
            events_by_club.setdefault(ev['club_id'], []).append(ev)

        if not clubs:
            self._empty_msg("No clubs available yet.")
            return

        _, sf = self._scrollable(self.content_frame)
        for club in clubs:
            card = tk.Frame(sf, bg="white", padx=16, pady=12,
                            highlightbackground="#E5E7EB", highlightthickness=1)
            card.pack(fill=tk.X, pady=8)

            tk.Label(card, text=club['name'], font=("Helvetica", 13, "bold"),
                     bg="white", fg="#1F2937").pack(anchor=tk.W, pady=(0, 4))
            tk.Label(card, text=f"📂 {club.get('category','')}",
                     font=("Helvetica", 9), bg="white", fg="#6B7280").pack(anchor=tk.W, pady=(0, 4))
            tk.Label(card, text=club.get('description',''), font=("Helvetica", 10),
                     bg="white", fg="#374151", wraplength=520, justify=tk.LEFT
                     ).pack(anchor=tk.W, pady=(0, 8))

            bot = tk.Frame(card, bg="white")
            bot.pack(fill=tk.X)
            tk.Label(bot, text=f"👥 {club.get('members',0)} members",
                     font=("Helvetica", 9), bg="white", fg="#4F46E5").pack(side=tk.LEFT)

            status = self.pm.get_club_membership_status(self.current_user_id, club['id'])
            if status == 'approved':
                tk.Label(bot, text="✅ Member", font=("Helvetica", 9, "bold"),
                         bg="white", fg="#10B981").pack(side=tk.RIGHT)
            elif status == 'pending':
                tk.Label(bot, text="⏳ Pending", font=("Helvetica", 9, "bold"),
                         bg="white", fg="#F59E0B").pack(side=tk.RIGHT)
            elif status == 'rejected':
                lnk = tk.Label(bot, text="📝 Re-apply", font=("Helvetica", 9, "bold"),
                               bg="white", fg="#EF4444", cursor="hand2")
                lnk.pack(side=tk.RIGHT)
                lnk.bind("<Button-1>", lambda e, c=club: self._join_club_dialog(c))
            else:
                lnk = tk.Label(bot, text="📝 Request to Join", font=("Helvetica", 9, "bold"),
                               bg="white", fg="#4F46E5", cursor="hand2")
                lnk.pack(side=tk.RIGHT)
                lnk.bind("<Button-1>", lambda e, c=club: self._join_club_dialog(c))

            if self.current_user and self.current_user.get('is_admin'):
                del_club_lbl = tk.Label(bot, text="🗑", font=("Helvetica", 9, "bold"),
                                        bg="white", fg="#EF4444", cursor="hand2")
                del_club_lbl.pack(side=tk.RIGHT, padx=(0, 12))
                del_club_lbl.bind("<Button-1>", lambda e, c=club: self._delete_club(c))

            if self.pm.is_club_admin(self.current_user_id, club['id']):
                adm = tk.Label(bot, text="⚙️ Manage", font=("Helvetica", 9, "bold"),
                               bg="white", fg="#DC2626", cursor="hand2")
                adm.pack(side=tk.RIGHT, padx=(0, 12))
                adm.bind("<Button-1>", lambda e, c=club: self._club_admin_dialog(c))

            # Show club events inline
            club_evs = events_by_club.get(club['id'], [])
            if club_evs:
                tk.Frame(card, bg="#E5E7EB", height=1).pack(fill=tk.X, pady=(10, 6))
                tk.Label(card, text="📅 Upcoming Events", font=("Helvetica", 9, "bold"),
                         bg="white", fg="#374151").pack(anchor=tk.W, pady=(0, 4))
                for ev in club_evs[:3]:  # show max 3 events per club
                    ev_frame = tk.Frame(card, bg="#F9FAFB", padx=10, pady=6,
                                       highlightbackground="#E5E7EB", highlightthickness=1)
                    ev_frame.pack(fill=tk.X, pady=2)
                    tk.Label(ev_frame, text=ev['title'], font=("Helvetica", 10, "bold"),
                             bg="#F9FAFB", fg="#1F2937").pack(anchor=tk.W)
                    details = []
                    if ev.get('event_date'):
                        details.append(f"📅 {ev['event_date']}")
                    if ev.get('location'):
                        details.append(f"📍 {ev['location']}")
                    if details:
                        tk.Label(ev_frame, text="  ".join(details), font=("Helvetica", 9),
                                 bg="#F9FAFB", fg="#6B7280").pack(anchor=tk.W)
                    if ev.get('organizer_id') == self.current_user_id or (self.current_user and self.current_user.get('is_admin')):
                        del_lbl = tk.Label(ev_frame, text="🗑", font=("Helvetica", 10),
                                           bg="#F9FAFB", fg="#EF4444", cursor="hand2")
                        del_lbl.pack(anchor=tk.E, pady=(4, 0))
                        del_lbl.bind("<Button-1>", lambda e, evt=ev: self._delete_club_event(evt))

    def _join_club_dialog(self, club):
        dlg = tk.Toplevel(self.root)
        dlg.title(f"Join {club['name']}")
        dlg.geometry("500x380")
        dlg.transient(self.root)
        dlg.grab_set()
        tk.Label(dlg, text=club['name'], font=("Helvetica", 16, "bold"), pady=16).pack()
        tk.Label(dlg, text=club.get('description',''), font=("Helvetica", 10),
                 fg="#6B7280", wraplength=440, justify=tk.LEFT).pack(padx=20)
        tk.Label(dlg, text="Why do you want to join? (optional)",
                 font=("Helvetica", 11, "bold"), pady=12).pack()
        ta = tk.Text(dlg, height=5, font=("Helvetica", 10), wrap=tk.WORD, padx=8, pady=6)
        ta.pack(fill=tk.BOTH, expand=True, padx=20)
        bf = tk.Frame(dlg, pady=14)
        bf.pack()
        def submit():
            msg = ta.get("1.0", tk.END).strip()
            if self.pm.request_club_membership(self.current_user_id, club['id'], msg):
                messagebox.showinfo("Sent", "Membership request submitted!", parent=dlg)
                dlg.destroy()
                self.show_clubs_page()
            else:
                messagebox.showerror("Error", "Could not submit request. You may already be a member.", parent=dlg)
        tk.Button(bf, text="Cancel", command=dlg.destroy, width=10).pack(side=tk.LEFT, padx=8)
        tk.Button(bf, text="Submit", command=submit, bg="#4F46E5", fg="white",
                  width=10, relief=tk.FLAT).pack(side=tk.LEFT, padx=8)

    def _club_admin_dialog(self, club):
        dlg = tk.Toplevel(self.root)
        dlg.title(f"Manage: {club['name']}")
        dlg.geometry("720x560")
        dlg.transient(self.root)
        dlg.grab_set()
        tk.Label(dlg, text=f"Membership Requests – {club['name']}",
                 font=("Helvetica", 15, "bold"), pady=16).pack()

        cv = tk.Canvas(dlg, bg="white", highlightthickness=0)
        sb = ttk.Scrollbar(dlg, orient="vertical", command=cv.yview)
        sf = tk.Frame(cv, bg="white")
        sf.bind("<Configure>", lambda e: cv.configure(scrollregion=cv.bbox("all")))
        cv.create_window((0, 0), window=sf, anchor="nw")
        cv.configure(yscrollcommand=sb.set)
        cv.pack(side=tk.LEFT, fill=tk.BOTH, expand=True)
        sb.pack(side=tk.RIGHT, fill=tk.Y)

        reqs = self.pm.get_club_membership_requests(club['id'])
        if not reqs:
            tk.Label(sf, text="No pending requests.", font=("Helvetica", 12),
                     bg="white", fg="#6B7280").pack(pady=40)
        else:
            for req in reqs:
                rf = tk.Frame(sf, bg="#F9FAFB", padx=16, pady=12,
                              highlightbackground="#E5E7EB", highlightthickness=1)
                rf.pack(fill=tk.X, padx=20, pady=(0, 10))
                tk.Label(rf, text=f"{req['name']}  ({req.get('department','')} – {req.get('batch_year','')})",
                         font=("Helvetica", 12, "bold"), bg="#F9FAFB", fg="#1F2937").pack(anchor=tk.W)
                if req.get('message'):
                    tk.Label(rf, text=f"Message: {req['message']}",
                             font=("Helvetica", 10), bg="#F9FAFB", fg="#6B7280",
                             wraplength=560, justify=tk.LEFT).pack(anchor=tk.W, pady=(4, 0))
                ts = req.get('request_date')
                tk.Label(rf, text=f"Requested: {str(ts)[:16] if ts else 'N/A'}",
                         font=("Helvetica", 9), bg="#F9FAFB", fg="#9CA3AF").pack(anchor=tk.W, pady=(4, 0))
                bf = tk.Frame(rf, bg="#F9FAFB")
                bf.pack(fill=tk.X, pady=(8, 0))
                def approve(rid=req['id']):
                    if self.pm.approve_club_membership_request(rid):
                        messagebox.showinfo("Done", "Approved!", parent=dlg)
                        dlg.destroy(); self._club_admin_dialog(club)
                    else:
                        messagebox.showerror("Error", "Failed.", parent=dlg)
                def reject(rid=req['id']):
                    if self.pm.reject_club_membership_request(rid):
                        messagebox.showinfo("Done", "Rejected.", parent=dlg)
                        dlg.destroy(); self._club_admin_dialog(club)
                    else:
                        messagebox.showerror("Error", "Failed.", parent=dlg)
                RoundedButton(bf, text="Reject", bg_color="#EF4444", fg_color="white",
                              command=reject, width=90, height=34).pack(side=tk.RIGHT, padx=(8,0))
                RoundedButton(bf, text="Approve", bg_color="#10B981", fg_color="white",
                              command=approve, width=90, height=34).pack(side=tk.RIGHT)

        tk.Button(dlg, text="Close", command=dlg.destroy,
                  font=("Helvetica", 10), pady=6, padx=20).pack(pady=14)

    def _post_club_event_dialog(self):
        dlg = tk.Toplevel(self.root)
        dlg.title("Post Club Event")
        dlg.geometry("560x520")
        dlg.transient(self.root)
        dlg.grab_set()
        tk.Label(dlg, text="Create a club event", font=("Helvetica", 16, "bold"), pady=16).pack()
        f = tk.Frame(dlg, padx=24)
        f.pack(fill=tk.X)

        tk.Label(f, text="Club", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(6,2))
        clubs = self.pm.get_all_clubs() if hasattr(self.pm, 'get_all_clubs') else []
        club_names = [c['name'] for c in clubs]
        club_var = tk.StringVar(value=club_names[0] if club_names else "")
        ttk.Combobox(f, textvariable=club_var, state="readonly",
                     values=club_names, font=("Helvetica", 11)).pack(fill=tk.X)

        tk.Label(f, text="Title", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        title_entry = tk.Entry(f, font=("Helvetica", 11))
        title_entry.pack(fill=tk.X)

        tk.Label(f, text="Location", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        location_entry = tk.Entry(f, font=("Helvetica", 11))
        location_entry.pack(fill=tk.X)

        tk.Label(f, text="Date", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        date_entry = tk.Entry(f, font=("Helvetica", 11))
        date_entry.pack(fill=tk.X)

        tk.Label(f, text="Description", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        desc_text = tk.Text(f, height=8, font=("Helvetica", 11), wrap=tk.WORD, padx=8, pady=6)
        desc_text.pack(fill=tk.BOTH, expand=True)

        bf = tk.Frame(dlg, pady=16)
        bf.pack()
        def submit():
            if not club_names:
                messagebox.showwarning("Required", "No clubs available to attach this event.", parent=dlg)
                return
            title = title_entry.get().strip()
            desc = desc_text.get("1.0", tk.END).strip()
            if not title or not desc:
                messagebox.showwarning("Required", "Please enter title and description.", parent=dlg)
                return
            club_id = None
            for c in clubs:
                if c['name'] == club_var.get():
                    club_id = c['id']
                    break
            if not club_id:
                messagebox.showerror("Error", "Selected club not found.", parent=dlg)
                return
            if self.pm.create_club_event(club_id, title, desc, date_entry.get().strip() or None,
                                          location_entry.get().strip(), self.current_user_id):
                dlg.destroy()
                self.show_clubs_page()
                messagebox.showinfo("Posted", "Club event posted! You can see it under the club.", parent=self.root)
            else:
                messagebox.showerror("Error", "Could not create club event.", parent=dlg)
        tk.Button(bf, text="Cancel", command=dlg.destroy, width=10).pack(side=tk.LEFT, padx=8)
        tk.Button(bf, text="Post", command=submit, bg="#4F46E5", fg="white",
                  width=10, relief=tk.FLAT).pack(side=tk.LEFT, padx=8)

    # ══════════════════════════════════════════
    #  BLOOD PAGE
    # ══════════════════════════════════════════

    def show_blood_page(self):
        self._clear_content()
        self._set_active_nav(self.show_blood_page)

        hdr = self._page_title("🩸 Blood Donation")
        tk.Label(self.content_frame, text="View blood donation requests and help save lives",
                 font=("Helvetica", 10), bg="#F9FAFB", fg="#6B7280").pack(anchor=tk.W, pady=(0, 14))

        RoundedButton(hdr, text="＋ Post Request", command=self._blood_request_dialog,
                      width=130, height=36, bg_color="#DC2626").pack(side=tk.RIGHT)

        conn = self.db.get_connection()
        cursor = conn.cursor(dictionary=True)
        try:
            cursor.execute("""
                SELECT br.*, u.full_name, u.email, u.phone, u.department
                FROM blood_requests br
                JOIN users u ON br.requester_id=u.id
                WHERE br.status='open'
                ORDER BY FIELD(br.urgency,'Critical','High','Normal'), br.created_at DESC
            """)
            requests = cursor.fetchall()
        except Exception as e:
            print(f"[blood] {e}")
            requests = []
        finally:
            cursor.close()

        if not requests:
            self._empty_msg("No active blood requests at the moment.")
            return

        urg_style = {
            'Critical': ("#DC2626", "#FEE2E2", "#991B1B"),
            'High':     ("#F97316", "#FFEDD5", "#7C2D12"),
            'Normal':   ("#4F46E5", "#EEF2FF", "#312E81"),
        }

        _, sf = self._scrollable(self.content_frame)
        for req in requests:
            border, badge_bg, badge_fg = urg_style.get(req.get('urgency','Normal'),
                                                        urg_style['Normal'])
            card = tk.Frame(sf, bg="white", padx=16, pady=12,
                            highlightbackground=border, highlightthickness=2)
            card.pack(fill=tk.X, pady=8)

            top = tk.Frame(card, bg="white")
            top.pack(fill=tk.X, pady=(0, 6))
            tk.Label(top, text=req['full_name'], font=("Helvetica", 12, "bold"),
                     bg="white", fg="#1F2937").pack(side=tk.LEFT)
            tk.Label(top, text=f"  {req.get('urgency','').upper()}  ",
                     font=("Helvetica", 9, "bold"), bg=badge_bg, fg=badge_fg,
                     padx=8, pady=2).pack(side=tk.LEFT, padx=8)
            tk.Label(top, text=req['blood_type'], font=("Helvetica", 11, "bold"),
                     bg="#FEE2E2", fg="#DC2626", padx=12, pady=3).pack(side=tk.RIGHT)
            is_own = req.get('requester_id') == self.current_user_id
            is_admin = self.current_user and self.current_user.get('is_admin')
            if is_own or is_admin:
                del_lbl = tk.Label(top, text="🗑", font=("Helvetica", 10),
                                   bg="white", fg="#EF4444", cursor="hand2")
                del_lbl.pack(side=tk.RIGHT, padx=(0, 8))
                del_lbl.bind("<Button-1>", lambda e, r=req: self._delete_blood_request(r))

            tk.Label(card, text=f"Reason: {req.get('reason','')}",
                     font=("Helvetica", 10), bg="white", fg="#374151").pack(anchor=tk.W, pady=(0, 6))
            tk.Label(card, text=f"📧 {req['email']}  |  📱 {req.get('phone','')}  |  {req.get('department','')}",
                     font=("Helvetica", 9), bg="white", fg="#6B7280").pack(anchor=tk.W, pady=(0, 8))
            RoundedButton(card, text="I Can Donate", width=110, height=32,
                          bg_color="#DC2626",
                          command=lambda r=req: messagebox.showinfo(
                              "Thank you!",
                              f"Please contact:\n📧 {r['email']}\n📱 {r.get('phone','N/A')}",
                              parent=self.root)
                          ).pack(anchor=tk.W)

    def _blood_request_dialog(self):
        dlg = tk.Toplevel(self.root)
        dlg.title("Post Blood Request")
        dlg.geometry("480x380")
        dlg.transient(self.root)
        dlg.grab_set()
        tk.Label(dlg, text="Post Blood Donation Request",
                 font=("Helvetica", 14, "bold"), pady=16).pack()
        f = tk.Frame(dlg, padx=28)
        f.pack(fill=tk.X)

        tk.Label(f, text="Blood Type", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(6,2))
        bt_var = tk.StringVar()
        ttk.Combobox(f, textvariable=bt_var, state="readonly",
                     values=["A+","A-","B+","B-","AB+","AB-","O+","O-"]).pack(fill=tk.X)

        tk.Label(f, text="Urgency", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        urg_var = tk.StringVar(value="Normal")
        ttk.Combobox(f, textvariable=urg_var, state="readonly",
                     values=["Normal","High","Critical"]).pack(fill=tk.X)

        tk.Label(f, text="Reason", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        reason_entry = tk.Entry(f, font=("Helvetica", 11))
        reason_entry.pack(fill=tk.X)

        bf = tk.Frame(dlg, pady=18)
        bf.pack()
        def submit():
            if not bt_var.get():
                messagebox.showwarning("Required", "Select a blood type.", parent=dlg)
                return
            conn = self.db.get_connection()
            cursor = conn.cursor()
            try:
                cursor.execute("""
                    INSERT INTO blood_requests (requester_id, blood_type, reason, urgency)
                    VALUES (%s,%s,%s,%s)
                """, (self.current_user_id, bt_var.get(),
                      reason_entry.get().strip(), urg_var.get()))
                conn.commit()
                messagebox.showinfo("Posted", "Blood request posted!", parent=dlg)
                dlg.destroy()
                self.show_blood_page()
            except Exception as e:
                messagebox.showerror("Error", str(e), parent=dlg)
            finally:
                cursor.close()
        tk.Button(bf, text="Cancel", command=dlg.destroy, width=10).pack(side=tk.LEFT, padx=8)
        tk.Button(bf, text="Post", command=submit, bg="#DC2626", fg="white",
                  width=10, relief=tk.FLAT).pack(side=tk.LEFT, padx=8)

    # ══════════════════════════════════════════
    #  COMPETE PAGE
    # ══════════════════════════════════════════

    def show_compete_page(self):
        self._clear_content()
        self._set_active_nav(self.show_compete_page)
        hdr = self._page_title("🏆 Competitions & Events")
        RoundedButton(hdr, text="＋ Post Competition", command=self._post_competition_dialog,
                      width=160, height=36, bg_color="#4F46E5").pack(side=tk.RIGHT)

        conn = self.db.get_connection()
        cursor = conn.cursor(dictionary=True)
        try:
            cursor.execute("""
                SELECT c.*, u.full_name AS organizer_name
                FROM competitions c
                LEFT JOIN users u ON c.organizer_id=u.id
                ORDER BY c.date ASC
            """)
            comps = cursor.fetchall()
        except Exception as e:
            print(f"[compete] {e}")
            comps = []
        finally:
            cursor.close()

        if not comps:
            self._empty_msg("No competitions scheduled yet.")
            return

        _, sf = self._scrollable(self.content_frame)
        for comp in comps:
            card = tk.Frame(sf, bg="white", padx=16, pady=12,
                            highlightbackground="#E5E7EB", highlightthickness=1)
            card.pack(fill=tk.X, pady=8)
            tk.Label(card, text=comp['name'], font=("Helvetica", 13, "bold"),
                     bg="white", fg="#1F2937").pack(anchor=tk.W, pady=(0, 4))
            tk.Label(card, text=comp.get('description',''), font=("Helvetica", 10),
                     bg="white", fg="#374151", wraplength=520, justify=tk.LEFT
                     ).pack(anchor=tk.W, pady=(0, 8))
            info = tk.Frame(card, bg="white")
            info.pack(fill=tk.X, pady=(0, 6))
            if comp.get('date'):
                tk.Label(info, text=f"📅 {comp['date']}", font=("Helvetica", 9),
                         bg="white", fg="#6B7280").pack(side=tk.LEFT, padx=(0, 14))
            if comp.get('max_participants'):
                tk.Label(info, text=f"👥 Max {comp['max_participants']}",
                         font=("Helvetica", 9), bg="white", fg="#6B7280"
                         ).pack(side=tk.LEFT, padx=(0, 14))
            if comp.get('prize_pool'):
                tk.Label(info, text=f"🏆 {comp['prize_pool']}",
                         font=("Helvetica", 9, "bold"), bg="white", fg="#DC2626"
                         ).pack(side=tk.LEFT)
            btn_frame = tk.Frame(card, bg="white")
            btn_frame.pack(anchor=tk.W, pady=(6, 0))
            RoundedButton(btn_frame, text="Request to Join", width=140, height=32,
                          bg_color="#4F46E5",
                          command=lambda c=comp: self._competition_request_dialog(c)
                          ).pack(side=tk.LEFT)
            is_organizer = comp.get('organizer_id') == self.current_user_id
            is_admin = self.current_user and self.current_user.get('is_admin')
            if is_organizer or is_admin:
                del_lbl = tk.Label(btn_frame, text="🗑", font=("Helvetica", 10),
                                   bg="white", fg="#EF4444", cursor="hand2")
                del_lbl.pack(side=tk.RIGHT, padx=(0, 10))
                del_lbl.bind("<Button-1>", lambda e, c=comp: self._delete_competition(c))
            if comp.get('organizer_name'):
                tk.Label(btn_frame, text=f"Organized by {comp['organizer_name']}",
                         font=("Helvetica", 9), bg="white", fg="#6B7280").pack(side=tk.LEFT, padx=(14, 0))

    def _post_competition_dialog(self):
        dlg = tk.Toplevel(self.root)
        dlg.title("Post a Competition")
        dlg.geometry("560x520")
        dlg.transient(self.root)
        dlg.grab_set()
        tk.Label(dlg, text="Create a compete post", font=("Helvetica", 16, "bold"), pady=16).pack()
        f = tk.Frame(dlg, padx=24)
        f.pack(fill=tk.X)

        tk.Label(f, text="Title", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(6,2))
        title_entry = tk.Entry(f, font=("Helvetica", 11))
        title_entry.pack(fill=tk.X)

        tk.Label(f, text="Description", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        desc_text = tk.Text(f, height=8, font=("Helvetica", 11), wrap=tk.WORD, padx=8, pady=6)
        desc_text.pack(fill=tk.BOTH, expand=True)

        tk.Label(f, text="Date", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        date_entry = tk.Entry(f, font=("Helvetica", 11))
        date_entry.pack(fill=tk.X)

        tk.Label(f, text="Prize / Goal", font=("Helvetica", 10, "bold"), anchor=tk.W).pack(fill=tk.X, pady=(10,2))
        prize_entry = tk.Entry(f, font=("Helvetica", 11))
        prize_entry.pack(fill=tk.X)

        bf = tk.Frame(dlg, pady=16)
        bf.pack()
        def submit():
            title = title_entry.get().strip()
            desc = desc_text.get("1.0", tk.END).strip()
            if not title or not desc:
                messagebox.showwarning("Required", "Please enter title and description.", parent=dlg)
                return
            conn = self.db.get_connection()
            cursor = conn.cursor()
            try:
                cursor.execute(
                    "INSERT INTO competitions (name, description, organizer_id, date, prize_pool) VALUES (%s,%s,%s,%s,%s)",
                    (title, desc, self.current_user_id, date_entry.get().strip() or None, prize_entry.get().strip() or None)
                )
                conn.commit()
                messagebox.showinfo("Posted", "Competition post created!", parent=dlg)
                dlg.destroy()
                self.show_compete_page()
            except Exception as e:
                messagebox.showerror("Error", str(e), parent=dlg)
            finally:
                cursor.close()
        tk.Button(bf, text="Cancel", command=dlg.destroy, width=10).pack(side=tk.LEFT, padx=8)
        tk.Button(bf, text="Post", command=submit, bg="#4F46E5", fg="white",
                  width=10, relief=tk.FLAT).pack(side=tk.LEFT, padx=8)

    def _competition_request_dialog(self, comp):
        dlg = tk.Toplevel(self.root)
        dlg.title("Request to Join")
        dlg.geometry("520x340")
        dlg.transient(self.root)
        dlg.grab_set()
        tk.Label(dlg, text=f"Request to join: {comp['name']}",
                 font=("Helvetica", 14, "bold"), pady=14).pack()
        tk.Label(dlg, text="Tell the organizer about your experience:",
                 font=("Helvetica", 11), pady=(0, 12)).pack()
        ta = tk.Text(dlg, height=8, font=("Helvetica", 11), wrap=tk.WORD, padx=10, pady=8)
        ta.pack(fill=tk.BOTH, expand=True, padx=20)
        ta.focus()
        bf = tk.Frame(dlg, pady=12)
        bf.pack()
        def send():
            msg = ta.get("1.0", tk.END).strip()
            if not msg:
                messagebox.showwarning("Required", "Please enter a message.", parent=dlg)
                return
            if self.pm.create_competition_request(comp['id'], self.current_user_id, msg):
                messagebox.showinfo("Sent", "Your request has been sent.", parent=dlg)
                dlg.destroy()
            else:
                messagebox.showerror("Error", "Could not send request.", parent=dlg)
        tk.Button(bf, text="Cancel", command=dlg.destroy, width=10).pack(side=tk.LEFT, padx=8)
        tk.Button(bf, text="Send", command=send, bg="#4F46E5", fg="white",
                  width=10, relief=tk.FLAT).pack(side=tk.LEFT, padx=8)

    # ══════════════════════════════════════════
    #  PROFILE PAGE
    # ══════════════════════════════════════════

    def show_profile_page(self):
        self._clear_content()
        self._set_active_nav(self.show_profile_page)

        hdr = self._page_title("👤 My Profile")
        RoundedButton(hdr, text="💾 Save Changes", command=self._save_profile,
                      width=140, height=38, bg_color="#4F46E5").pack(side=tk.RIGHT)

        _, sf = self._scrollable(self.content_frame)

        # ── Photo ────────────────────────────
        photo_sec = tk.Frame(sf, bg="#F9FAFB")
        photo_sec.pack(pady=(0, 10))
        self.profile_photo = ProfilePhotoWidget(photo_sec, size=120,
                                                command=self._change_photo)
        self.profile_photo.pack()
        if self.current_user and self.current_user.get("profile_photo_path"):
            self.profile_photo.set_image(self.current_user["profile_photo_path"])

        # ── Basic info ───────────────────────
        sec = self._section(sf, "Basic Information")
        self._entry_name = self._labeled_entry(sec, "Full Name")
        self._entry_email = self._labeled_entry(sec, "Email Address")
        self._entry_phone = self._labeled_entry(sec, "Phone Number")

        tk.Label(sec, text="Bio", font=("Helvetica", 10, "bold"),
                 bg="#F9FAFB", fg="#374151").pack(anchor=tk.W, pady=(10, 4))
        bio_wrap = tk.Frame(sec, bg="#D1D5DB", padx=1, pady=1)
        bio_wrap.pack(fill=tk.X)
        self._bio_text = tk.Text(bio_wrap, height=4, font=("Helvetica", 11),
                                 fg="#1F2937", bg="white", relief=tk.FLAT,
                                 wrap=tk.WORD, padx=8, pady=8)
        self._bio_text.pack(fill=tk.X)

        if self.current_user:
            u = self.current_user
            self._entry_name.set(u.get("full_name",""))
            self._entry_email.set(u.get("email",""))
            self._entry_phone.set(u.get("phone","") or "")
            if u.get("bio"):
                self._bio_text.insert("1.0", u["bio"])

        # ── Academic info ─────────────────────
        sec2 = self._section(sf, "Academic Information")
        self._dept_var = self._labeled_combo(
            sec2, "Department",
            ["Computer Science","Engineering","Business","Medicine",
             "Arts","Law","Social Science","Other"]
        )
        self._batch_var = self._labeled_combo(
            sec2, "Batch Year",
            [str(y) for y in range(2020, 2027)]
        )
        self._gender_var = self._labeled_combo(
            sec2, "Gender",
            ["Male","Female","Other"]
        )
        if self.current_user:
            u = self.current_user
            if u.get("department"): self._dept_var.set(u["department"])
            if u.get("batch_year"): self._batch_var.set(str(u["batch_year"]))
            if u.get("gender"):    self._gender_var.set(u["gender"])

        # ── Blood group ───────────────────────
        sec3 = self._section(sf, "Blood Group")
        self._blood_var = tk.StringVar(
            value=self.current_user.get("blood_group","") if self.current_user else ""
        )
        bg_frame = tk.Frame(sec3, bg="#F9FAFB")
        bg_frame.pack(pady=8)
        for i, bg in enumerate(["A+","A-","B+","B-","AB+","AB-","O+","O-"]):
            BloodGroupButton(bg_frame, text=bg, variable=self._blood_var
                             ).grid(row=i//4, column=i%4, padx=8, pady=8)

        # ── Interests ─────────────────────────
        sec4 = self._section(sf, "Interests")
        all_interests = self.pm.get_all_interests()
        itag_frame = tk.Frame(sec4, bg="#F9FAFB")
        itag_frame.pack(pady=8, fill=tk.X)
        self._itags = {}
        for i, interest in enumerate(all_interests):
            tag = InterestTag(itag_frame, text=interest["name"],
                              command=self._interest_toggle)
            tag.grid(row=i//5, column=i%5, padx=8, pady=8)
            if interest["name"] in self.selected_interests:
                tag.set_selected(True)
            self._itags[interest["name"]] = tag

    def _section(self, parent, title):
        frame = tk.LabelFrame(parent, text=f"  {title}  ",
                              font=("Helvetica", 11, "bold"),
                              bg="#F9FAFB", fg="#374151", padx=18, pady=14)
        frame.pack(fill=tk.X, pady=10)
        return frame

    def _labeled_entry(self, parent, label):
        tk.Label(parent, text=label, font=("Helvetica", 10, "bold"),
                 bg="#F9FAFB", fg="#374151").pack(anchor=tk.W, pady=(8, 3))
        e = ModernEntry(parent, placeholder=f"Enter {label.lower()}")
        e.pack(fill=tk.X, pady=(0, 4))
        return e

    def _labeled_combo(self, parent, label, values):
        tk.Label(parent, text=label, font=("Helvetica", 10, "bold"),
                 bg="#F9FAFB", fg="#374151").pack(anchor=tk.W, pady=(10, 3))
        var = tk.StringVar()
        ttk.Combobox(parent, textvariable=var, values=values,
                     state="readonly", font=("Helvetica", 11), width=42).pack(fill=tk.X, pady=(0, 4))
        return var

    def _interest_toggle(self, name, selected):
        if selected:
            self.selected_interests.add(name)
        else:
            self.selected_interests.discard(name)

    def _change_photo(self):
        path = filedialog.askopenfilename(
            title="Select Profile Photo",
            filetypes=[("Images", "*.png *.jpg *.jpeg *.gif *.bmp"), ("All", "*.*")]
        )
        if path:
            fname = f"user_{self.current_user_id}_{datetime.now().strftime('%Y%m%d%H%M%S')}.png"
            dest = os.path.join("assets/profile_photos", fname)
            try:
                shutil.copy(path, dest)
                self.profile_photo.set_image(dest)
            except Exception as e:
                messagebox.showerror("Error", f"Could not save photo: {e}", parent=self.root)

    def _save_profile(self):
        if not self.current_user_id:
            messagebox.showerror("Error", "No user logged in.", parent=self.root)
            return
        data = {
            "full_name": self._entry_name.get(),
            "email":     self._entry_email.get(),
            "phone":     self._entry_phone.get(),
            "bio":       self._bio_text.get("1.0", tk.END).strip(),
            "department":self._dept_var.get(),
            "gender":    self._gender_var.get(),
            "blood_group":self._blood_var.get(),
            "profile_photo_path": self.profile_photo.get_image_path() or "",
        }
        try:
            batch = int(self._batch_var.get())
            data["batch_year"] = batch
        except (ValueError, AttributeError):
            pass

        if not data["full_name"]:
            messagebox.showerror("Error", "Full name is required.", parent=self.root)
            return
        if not data["email"]:
            messagebox.showerror("Error", "Email is required.", parent=self.root)
            return

        ok = self.pm.update_user(self.current_user_id, data)
        self.pm.update_user_interests(self.current_user_id, list(self.selected_interests))

        if ok:
            self.current_user = self.pm.get_user(self.current_user_id)
            self._update_sidebar_user()
            messagebox.showinfo("Saved", "Profile saved successfully!", parent=self.root)
        else:
            messagebox.showerror("Error", "Failed to save profile.", parent=self.root)


# ══════════════════════════════════════════
#  ENTRY POINT
# ══════════════════════════════════════════

def main():
    root = tk.Tk()
    try:
        from ctypes import windll
        windll.shcore.SetProcessDpiAwareness(1)
    except Exception:
        pass
    UniLinkApp(root)
    root.mainloop()


if __name__ == "__main__":
    main()
