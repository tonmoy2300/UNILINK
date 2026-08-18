# UniLink – University Connection Platform

This repo contains two versions of the app:

- **`laravel-app/`** — the current, actively developed version (PHP/Laravel web app), now with a Neo-Brutalism UI (bold flat colors, thick black borders, hard offset shadows). See below.
- **Root folder (`main.py`, `modules/`, `database/`)** — the original desktop prototype (Tkinter + MySQL). Instructions further down.

New here? See [GITHUB_SETUP.md](GITHUB_SETUP.md) for how this repo got onto GitHub and how to push your own changes.

---

## 🚀 Running the Laravel app (current version)

The app already has its dependencies installed (`vendor/`, `node_modules/`) and is configured to use **SQLite** locally, so no MySQL/XAMPP setup is needed.

1. Open a terminal in `laravel-app/`:
   ```
   cd laravel-app
   ```
2. Make sure the `pdo_sqlite` PHP extension is enabled (uncomment `extension=pdo_sqlite` in your `php.ini` if it's commented out, then restart your terminal).
3. Start the server:
   ```
   php artisan serve --port=8000
   ```
4. Open http://127.0.0.1:8000 in your browser.
5. (Optional, for the frontend assets) In a separate terminal:
   ```
   npm run dev
   ```

The database (`database/database.sqlite`) is already migrated and seeded with demo data. If you need to reset/reseed it:
```
php artisan migrate:fresh --seed
```

### 🔑 Demo login

| Email                  | Password | Role  |
|------------------------|----------|-------|
| admin@bubt.edu.bd      | password | Admin |

(Other seeded users use auto-generated `student####@bubt.edu.bd` emails, all with password `password`.)

To use MySQL instead of SQLite, edit `laravel-app/.env` and switch the commented-out `DB_CONNECTION=mysql` block back on.

---

## 🖥️ Running the original desktop prototype (Tkinter + MySQL)

Welcome! This is a simple desktop app to connect university students. You can share posts, join clubs, swipe for hangouts, and more. No coding experience needed to run it!

---

## 🚀 How to Run the App (Step-by-Step)

### Step 1: Install Python
If you don't have Python installed:
1. Go to [python.org](https://www.python.org/downloads/)
2. Download the latest version for Windows
3. Run the installer and check "Add Python to PATH"
4. Open Command Prompt and type `python --version` to check

### Step 2: Install MySQL (Database)
The app needs MySQL to store data. We recommend XAMPP (easy for beginners):
1. Download XAMPP from [apachefriends.org](https://www.apachefriends.org/download.html)
2. Install it (choose default options)
3. Open XAMPP Control Panel
4. Start "MySQL" by clicking the Start button next to it
5. That's it! MySQL is running with default settings (no password needed)

### Step 3: Install Required Software
1. Open Command Prompt (search for "cmd" in Windows)
2. Navigate to the folder where you have this project (e.g., `cd Downloads\unilink_fixed\unilink_fixed`)
3. Run this command:
   ```
   pip install mysql-connector-python bcrypt pillow
   ```
   This installs the needed libraries.

### Step 4: Set Up the Database
1. In Command Prompt, make sure you're in the project folder
2. Run:
   ```
   python database/setup_database.py
   ```
   This creates the database and adds demo data.

### Step 5: Run the App
1. In Command Prompt, run:
   ```
   python main.py
   ```
2. The app window will open!

---

## 🔑 Demo Accounts to Login

Use these to try the app:

| Email                          | Password    | Role                  |
|--------------------------------|-------------|-----------------------|
| alice.johnson@university.edu   | admin123   | Admin + Club Owner   |
| bob.smith@university.edu       | password123| Regular User         |
| carol.white@university.edu     | password123| Regular User         |

Just copy-paste the email and password into the login screen.

---

## 📱 What You Can Do

- **Home**: See university news, posts, and upcoming club events
- **Hangout**: Swipe left/right on hangout offers (like Tinder for study buddies!)
- **Clubs**: Join university clubs and post club events
- **Blood**: Post or find blood donation requests
- **Compete**: Post competitions and request to join
- **Profile**: Update your info and interests

---

## 🛠️ Troubleshooting

- **App doesn't start?** Make sure MySQL is running in XAMPP
- **Login fails?** Use the demo accounts above
- **Error messages?** Check if Python and pip are installed correctly

If you have issues, feel free to ask for help!

---

## 📝 Notes for Developers

If you want to modify the code:
- Main app: `main.py`
- Database setup: `database/setup_database.py`
- User management: `modules/profile_manager.py`
- Database connection: `modules/db_connection.py`

Happy connecting! 🎓

### Feature status

| Feature | Status |
|---|---|
| Hangout (group chat) | ✅ Working |
| University Clubs + Join requests | ✅ Working |
| Club admin approval panel | ✅ Working (Admin account) |
| Blood donation board | ✅ Working |
| Post blood requests | ✅ Working |
| Competitions & Events | ✅ Working |
| Profile editing | ✅ Working |
| Profile photo upload | ✅ Working (requires pillow) |
| Interest tags | ✅ Working |
| Blood group selection | ✅ Working |
| Session management | ✅ Working |

---

## 📁 Structure
```
unilink/
├── main.py                        ← Launch this
├── requirements.txt
├── database/
│   └── setup_database.py          ← Run once to set up MySQL
├── modules/
│   ├── db_connection.py           ← MySQL connection
│   ├── profile_manager.py         ← All business logic
│   └── ui_components.py           ← Custom Tkinter widgets
└── assets/
    └── profile_photos/            ← Uploaded photos stored here
```

---

## 🛠 Troubleshooting

**"Cannot connect to MySQL"**
→ Make sure MySQL / XAMPP is running.
→ Check the password in `db_connection.py` and `setup_database.py`.

**Login fails with correct password**
→ Re-run `python database/setup_database.py` to recreate demo users.

**Profile photos not showing**
→ Install Pillow: `pip install pillow`
