# UniLink — Project Proposal & CRC Cards

## 1. Project Overview

**UniLink** is a campus social platform for BUBT students that consolidates several everyday campus needs into one application: a social feed, student clubs, competitions, study-group/meetup requests ("LinkUp"), and an emergency blood-donor network — with admin moderation tooling to keep the community safe.

**Problem statement.** Campus communication today is scattered across Facebook groups, WhatsApp chats, and word of mouth: club announcements get lost, urgent blood requests don't reach donors in time, and there's no single place to find study partners or verify that the people you're interacting with are actually fellow students. UniLink solves this by restricting membership to verified university email addresses and giving every one of these interactions (posts, clubs, competitions, linkups, blood requests) a dedicated, structured, moderated home.

**Target users.** BUBT university students (primary users), club administrators/organizers (elevated permissions within their club), and platform administrators (site-wide moderation).

**Core objectives**
- Let students post updates, and comment/react on a shared campus feed.
- Let students discover and join clubs, with an approval workflow and club-scoped announcements/events.
- Let students create and join competitions.
- Let students request and respond to study/meetup sessions ("LinkUp").
- Let students broadcast urgent blood donation requests and let donors respond, with contact details revealed only after mutual consent.
- Give admins tools to ban/unban users and resolve or dismiss user-filed reports.

**Scope boundary.** Server-rendered web application (Laravel + Blade), single-university deployment (email-domain gated), no native mobile app or public API in this phase.

## 2. Class Responsibility Collaborator (CRC) Cards

Each card below corresponds to a domain model in `app/Models/`. Responsibilities are grouped as **knows** (state it owns) and **does** (behavior it exposes); collaborators are the other classes it directly interacts with.

---

### User
| Responsibility | Collaborator |
|---|---|
| Knows profile info (name, university email, batch/department, bio, profile photo) and account status (active/banned, admin flag) | — |
| Knows its own posts, club memberships/admin roles, linkup requests/responses, blood requests/responses, filed reports, interests | Post, ClubMember, ClubAdmin, LinkupRequest, LinkupResponse, BloodRequest, BloodResponse, Report, Interest |
| Authenticates via email/password or Google OAuth | AuthenticatedSessionController, GoogleController |
| Determines whether it is a site admin or a given club's admin | Club, ClubAdmin |
| Creates posts, joins clubs/competitions, submits linkup and blood requests/responses | Post, Club, Competition, LinkupRequest, BloodRequest |

---

### Post
| Responsibility | Collaborator |
|---|---|
| Knows its author, optional owning club, body content, and timestamps | User, Club |
| Knows its likes and comments | PostLike, PostComment |
| Reports whether a given user has liked it | User, PostLike |
| Enforces who may view/edit/delete it | PostPolicy |

---

### PostComment
| Responsibility | Collaborator |
|---|---|
| Knows its author, parent post, and comment text | User, Post |
| Enforces who may delete it | PostCommentPolicy |

---

### PostLike
| Responsibility | Collaborator |
|---|---|
| Records that a user liked a specific post (join record) | User, Post |

---

### Club
| Responsibility | Collaborator |
|---|---|
| Knows its name, description, and membership list | ClubMember, User |
| Knows its admins, posts, and events | ClubAdmin, Post, ClubEvent |
| Tracks pending membership requests separately from approved members | ClubMember |
| Determines whether a given user administers it | User, ClubAdmin |
| Enforces creation, membership-approval, posting, and deletion rules | ClubPolicy |

---

### ClubMember
| Responsibility | Collaborator |
|---|---|
| Records a user's membership/join-request status (pending/approved) in a club | User, Club |

---

### ClubAdmin
| Responsibility | Collaborator |
|---|---|
| Records that a user holds an administrator role for a specific club | User, Club |

---

### ClubEvent
| Responsibility | Collaborator |
|---|---|
| Knows its owning club, organizing user, title/description, and schedule | Club, User |

---

### Competition
| Responsibility | Collaborator |
|---|---|
| Knows its organizer, title/rules/details, and schedule | User |
| Knows the users who have requested to join | CompetitionRequest |
| Enforces creation, joining, and deletion rules | CompetitionPolicy |

---

### CompetitionRequest
| Responsibility | Collaborator |
|---|---|
| Records a user's request to join a specific competition | User, Competition |

---

### LinkupRequest
| Responsibility | Collaborator |
|---|---|
| Knows the requesting user, topic/details, and status (open/closed) | User |
| Knows all responses to the request | LinkupResponse |
| Determines whether a given user owns it | User |
| Enforces creation, response, and close/delete rules | LinkupRequestPolicy |

---

### LinkupResponse
| Responsibility | Collaborator |
|---|---|
| Records a user's response (offer to join/help) to a linkup request | User, LinkupRequest |
| Triggers a notification to the request owner | NewLinkupResponse |

---

### BloodRequest
| Responsibility | Collaborator |
|---|---|
| Knows the requesting user, blood group/urgency/details, and status | User |
| Knows the responding donors and who ultimately fulfilled the request | BloodResponse, User |
| Determines whether a given user owns it | User |
| Enforces creation, response, and close/delete rules | BloodRequestPolicy |

---

### BloodResponse
| Responsibility | Collaborator |
|---|---|
| Knows the donor, the associated request, and consent status | User, BloodRequest |
| Determines whether contact info has been mutually revealed | BloodRequest |
| Records donor consent and triggers contact-reveal notification | BloodContactRevealed notification |
| Enforces who may give consent | BloodResponsePolicy |

---

### Report
| Responsibility | Collaborator |
|---|---|
| Knows the reporting user and the reported entity (post, comment, club, etc. via polymorphic relation) | User, reportable model (Post, PostComment, ...) |
| Is resolved or dismissed by an admin | AdminController |

---

### Interest
| Responsibility | Collaborator |
|---|---|
| Knows its name/category | — |
| Knows which users selected it | User |

---

## 3. Supporting (Non-Persistent) Collaborators

These aren't Eloquent models but participate heavily in the collaborations above:

- **Controllers** (`FeedController`, `ClubController`, `CompetitionController`, `LinkupController`, `BloodController`, `NotificationController`, `ReportController`, `AdminController`, `ProfileController`) — orchestrate requests between routes, models, and views.
- **Policies** (`PostPolicy`, `ClubPolicy`, `CompetitionPolicy`, `LinkupRequestPolicy`, `BloodRequestPolicy`, `BloodResponsePolicy`, `PostCommentPolicy`) — centralize authorization decisions referenced in the cards above.
- **Form Requests** (`StorePostRequest`, `StoreClubRequest`, `StoreCompetitionRequest`, `StoreLinkupRequest`, `StoreBloodRequestRequest`, etc.) — validate input before it reaches a model.
- **Notifications** (`NewClubJoinRequest`, `ClubMembershipDecided`, `NewClubAnnouncement`, `NewLinkupResponse`, `NewBloodResponse`, `BloodContactRevealed`) — deliver in-app alerts triggered by model events.

## 4. Proposed Milestones

1. **Foundation** — auth (email + Google), university-email restriction, profile management, admin scaffolding.
2. **Feed** — posts, likes, comments, reporting.
3. **Clubs** — creation, join/approve workflow, club posts and events.
4. **Competitions & LinkUp** — creation, joining, responses.
5. **Blood Donation** — requests, donor responses, consent-gated contact reveal, notifications.
6. **Admin & Moderation** — ban/unban, report resolution dashboard.
7. **Polish** — notifications UI, styling pass, deployment (Docker).
