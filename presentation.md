# UniLink Presentation Script

## Presentation Format

**Project:** UniLink - University Connection Platform  
**Target users:** BUBT students, club administrators, and platform administrators  
**Presenters:** Five people  
**Suggested duration:** 15-20 minutes

> This script describes features that are implemented in the current project. The comparison and future plans are presented as evaluation and proposals, not as claims that UniLink already has every planned feature.

---

## Slide 1 - Title and Introduction

**Speaker 1**

Good morning/afternoon everyone. We are presenting **UniLink**, a university-focused web platform built to help students connect, communicate, and coordinate campus activities in one place.

The main idea is simple: students should not need to search through many Facebook groups, WhatsApp chats, and personal contacts to find a club, a study partner, a competition, or an urgent blood donor.

UniLink brings these activities together in one structured and moderated platform. It includes a campus feed, clubs, study and hangout requests, blood donation requests, competitions, messaging, notifications, and administrative moderation.

Our presentation will explain why the project is necessary, how it works technically, what it offers compared with common university communication tools, what technologies were used, and how we plan to improve it in the future.

---

## Slide 2 - The Problem and Why UniLink Is Necessary

**Speaker 1**

University communication is often fragmented. Important information can be spread across Facebook groups, Messenger conversations, WhatsApp groups, notice boards, and word of mouth.

This creates several problems:

- Club announcements and events can be missed.
- Students may struggle to find people with similar academic or personal interests.
- Study-group and project-team formation is informal and difficult to search.
- Urgent blood requests may not reach suitable donors quickly.
- Competition information and participant requests are not always organized.
- There is usually no single campus-specific moderation and reporting system.

UniLink addresses this problem by providing dedicated sections for each activity. It is designed for one university community, so users can discover relevant people and information more easily.

For the first phase, registration is restricted to approved university email domains and selected Gmail accounts. This provides a more trusted environment than a completely open social network.

---

## Slide 3 - Main Features

**Speaker 2**

UniLink is organized into several connected modules.

First, the **campus feed** allows students to publish updates, like posts, and comment on them.

Second, the **clubs module** allows students to discover clubs, submit membership requests, manage club roles, publish announcements, and organize events.

Third, **LinkUp** allows students to create study-group, hangout, or team-finding requests. Other students can respond, and the request owner decides who is accepted.

Fourth, the **blood donation board** allows a student to request a blood group and urgency level, while donors can respond. Contact information is not revealed immediately; it is revealed only after mutual consent.

Fifth, the **competitions module** allows organizers to create competitions and students to apply. Approved participants can use a group conversation when the competition has enough approved members.

The platform also includes direct messaging, notifications, user profiles, reports, and admin tools for banning users and handling flagged content.

---

## Slide 4 - A Typical User Journey

**Speaker 2**

Let us explain how a normal action works using the example of joining a private club.

1. The student opens a club page and submits a join request.
2. The browser sends a request to the Laravel application.
3. The route in `routes/web.php` sends that request to the club controller.
4. The controller checks the club rules and the student's current membership status.
5. A membership record is saved with a pending status.
6. The club administrators receive a notification.
7. An administrator approves or rejects the request.
8. If approved, the student's membership becomes active and the student can access member features.

The same general pattern is used for LinkUp responses, competition applications, and blood donation responses: one user creates a request, another user responds, and an approval or consent step controls what happens next.

This gives the system a consistent and understandable workflow instead of treating every feature as an unrelated tool.

---

## Slide 5 - Architecture: How the Project Works

**Speaker 3**

UniLink follows Laravel's **Model-View-Controller architecture**, commonly called MVC.

The flow is:

```text
Browser request -> Route -> Controller -> Model and Database -> View -> HTML response
```

- **Routes** define which URL and HTTP method should trigger an action.
- **Controllers** contain the feature logic and coordinate the request.
- **Models** represent database records and relationships using Laravel Eloquent.
- **Migrations** define the database tables and keep the schema version-controlled.
- **Blade views** generate the HTML pages shown to users.
- **Middleware and policies** protect routes and actions.

For example, when a student posts to the feed, the route calls the feed controller. The controller validates the input, checks authorization, saves a `Post` model, and returns the feed view. The view renders the post, its likes, and its comments in the browser.

Because the features follow the same route-to-controller-to-model-to-view pattern, the application is easier to understand, test, and extend.

---

## Slide 6 - Database and Security Design

**Speaker 3**

The database contains separate models for users, posts, comments, likes, clubs, club memberships, club roles, events, competitions, LinkUp requests, blood requests, responses, messages, and reports.

Some important database design choices are:

- A club membership is more than a simple connection. It stores pending, approved, or rejected status and the student's request message.
- Club administrators are stored separately so the system can support roles such as owner, admin, and manager.
- Reports use a polymorphic relationship, allowing one report table to refer to different types of content.
- Database constraints help prevent duplicate membership requests.

Security is handled at multiple levels:

- Passwords are hashed using Laravel's password hashing system.
- Forms use CSRF protection.
- Form Requests validate incoming data.
- Policies check whether a user can modify a specific record.
- Middleware protects authenticated, verified, active, and admin-only areas.
- Write actions use a rate limiter to reduce spam.
- Sensitive blood-contact information requires explicit consent from both sides.

The current project does not yet include every production security feature, such as two-factor authentication or full data-at-rest encryption. Being clear about these limits helps us identify the next improvements.

---


## Slide 8 - Comparison With Other University Communication Options

**Speaker 4**

UniLink is not trying to replace every system used by a university. It solves a different problem from an official student information system or learning management system.

A typical comparison looks like this:

| Option | Strength | Limitation compared with UniLink |
|---|---|---|
| Facebook groups | Large existing audience and easy sharing | Information is mixed together, membership may be difficult to verify, and club, blood, and competition workflows are not structured |
| WhatsApp or Messenger groups | Fast real-time conversation | Important information can disappear in chat history; search, approvals, roles, and moderation are limited or scattered |
| Official university portal | Formal notices, courses, grades, and administration | Usually not designed for peer discovery, social interaction, study matching, clubs, or donor coordination |
| Separate club pages or spreadsheets | Useful for one organization | Students must visit many places, and data is duplicated across systems |
| UniLink | One university-focused space with structured requests, approvals, profiles, notifications, and moderation | The current version is focused on one university and still needs broader deployment, mobile support, and production-scale validation |

The key difference is integration. UniLink combines social communication with structured campus workflows. For example, a blood request is not just a message: it has a blood group, urgency, response records, and a privacy-preserving consent process.

This comparison should be understood as a design comparison with common tools, not as a claim that every university uses exactly the same platform.

---

## Slide 9 - Technology Stack

**Speaker 5**

UniLink is built as a server-rendered Laravel web application.

### Backend

- **PHP 8.3** is the main programming language.
- **Laravel 13** provides routing, controllers, authentication support, validation, ORM, migrations, notifications, and queues.
- **Laravel Breeze** provides the basic email/password authentication flow, including registration, login, password reset, and email verification.
- **Laravel Socialite** supports optional Google OAuth login.
- **Eloquent ORM** connects PHP models with database tables.

### Frontend

- **Blade** generates server-rendered HTML pages.
- **Tailwind CSS** provides the utility-based styling system.
- **Alpine.js** provides lightweight interactions such as dropdowns and toggles.
- **Vite** bundles the CSS and JavaScript assets.

### Data and deployment

- **SQLite** is used for simple local development.
- **MySQL** can be used in production through environment configuration.
- **Pest/PHPUnit** are used for automated tests.
- **Docker and Docker Compose** support repeatable deployment.
- **Railway** is documented as a possible online demo deployment option.

We chose Laravel because it includes the common web application building blocks, allowing us to focus on the actual campus features instead of writing authentication, database, and routing infrastructure from scratch.

We chose Blade and Alpine.js because the application is mostly server-rendered pages with small interactive elements. A large single-page JavaScript framework would add complexity that is not necessary for the current scope.

---

## Slide 10 - Testing and Current Project Status

**Speaker 5**

Testing is important because a feature appearing in the interface does not automatically mean that its rules are correctly enforced.

The project includes feature tests that can create a temporary database, authenticate a test user, perform an HTTP action, and check both the response and the database state.

Testing helped identify problems such as competition capacity not being enforced correctly and a migration not having been applied to the working database. These examples show why we test behavior, not only whether a page loads.

The current project is a working web application with seeded demo data. A fresh database can be migrated and seeded for demonstration, and the project has local and Docker-based setup instructions.

The current scope is a single-university, server-rendered web application. It is not yet a native mobile app, a multi-university SaaS platform, or a public API.

---

## Slide 11 - Future Plans and Proposed Updates

**Speaker 1**

Our future plans are divided into short-term, medium-term, and long-term improvements.

### Short-term updates

- Add a privacy policy, terms of service, consent explanations, and clearer data-retention rules.
- Improve automated test coverage, especially around competition capacity and approval workflows.
- Add database transactions and locking for capacity-limited actions so two users cannot take the final available place at the same time.
- Improve error messages, accessibility, search, filtering, and notification usability.
- Add image upload validation and stronger moderation tools.

### Medium-term updates

- Add a responsive mobile-first experience and possibly a Progressive Web App.
- Add richer campus search for clubs, users, events, competitions, and blood requests.
- Add calendar integration for club events and competition deadlines.
- Add email or push notifications for urgent requests, with user-controlled preferences.
- Add analytics dashboards for administrators while protecting student privacy.
- Introduce Redis or another scalable cache/session layer when traffic grows.

### Long-term updates

- Build a dedicated Android/iOS mobile application or expand the PWA.
- Support multiple universities through configurable domains, branding, roles, and policies.
- Provide a documented API for approved mobile and university integrations.
- Add stronger identity verification, optional two-factor authentication, and more detailed audit logs.
- Integrate official university services only after authorization and privacy review.

These updates would move UniLink from a strong academic project and demo platform toward a reliable production service for real students.

---

## Slide 12 - Conclusion

**Speaker 2**

To conclude, UniLink is necessary because university communication is often scattered and difficult to organize.

It provides one platform for campus updates, clubs, study and hangout connections, blood donation coordination, competitions, messaging, and moderation.

Technically, it uses Laravel MVC with PHP, Blade, Alpine.js, Tailwind CSS, Vite, and a relational database. Its approval workflows, policies, notifications, and privacy controls make the features more structured than ordinary group chats.

Compared with Facebook groups, messaging groups, portals, and isolated club tools, UniLink's main advantage is that it combines campus discovery with purpose-built workflows in one university-focused system.

The next stage is to strengthen production readiness: improve privacy documentation, testing, concurrency control, scalability, mobile access, and eventually multi-university support.

Thank you. We are ready to answer your questions.

---

## Speaker Responsibilities At A Glance

| Speaker | Main responsibility | Slides |
|---|---|---|
| Speaker 1 | Problem, purpose, introduction, future direction | 1, 2, 11 |
| Speaker 2 | Features, user journey, conclusion | 3, 4, 12 |
| Speaker 3 | MVC architecture, database, security | 5, 6 |
| Speaker 4 | Clubs, moderation, comparison with other options | 7, 8 |
| Speaker 5 | Technology stack, testing, current status | 9, 10 |

## Short Demo Sequence

1. Open the landing page and explain the target BUBT community.
2. Log in with the seeded admin account.
3. Show the campus feed and a post with likes/comments.
4. Open a club and show membership status, roles, and events.
5. Show a LinkUp request or competition application workflow.
6. Show a blood request and explain mutual-consent contact reveal.
7. Open notifications and messages.
8. Show the admin dashboard and report/moderation area.

## Likely Questions And Short Answers

**Why not use Facebook or WhatsApp?**  
They are useful for conversation, but they do not provide one structured, searchable, university-specific workflow for clubs, blood requests, competitions, approvals, and moderation.

**Why Laravel?**  
Laravel provides routing, authentication, validation, ORM, migrations, notifications, and security conventions, so the team can focus on solving the campus coordination problem.

**Why SQLite?**  
It is easy to run locally because it requires no separate database server. The application can switch to MySQL in production through environment configuration.

**How is blood-request privacy protected?**  
Contact details are revealed only after both the requester and donor give explicit consent.

**What is a current limitation?**  
The current version is designed for one university and does not yet include native mobile apps, two-factor authentication, or full production-scale concurrency and load testing.

**How can the project grow?**  
The next priorities are stronger privacy and legal preparation, better tests, transaction locking, mobile access, scalable infrastructure, and eventually configurable support for multiple universities.
