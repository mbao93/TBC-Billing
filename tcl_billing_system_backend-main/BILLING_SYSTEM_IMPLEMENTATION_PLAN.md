# Nyumbani App Billing System – Implementation Plan

**Based on:** BILLING SYSTEM BRD (Nyumbani App) v1.0  
**Current codebase:** Nyumbani App Backend (Laravel)  
**Last updated:** 2026-01-25  

**Phase 1 status:** Implemented (migrations, models, GePG mock, billing profiles, payments, subscriptions, invoices, receipts, PDF export).

---

## 1. Executive Summary

This plan maps the BRD to your existing Laravel backend and outlines what to build, change, or extend. It uses a phased approach so you can deliver value incrementally while staying aligned with the BRD.

---

## 2. Current State vs BRD Requirements

### 2.1 What You Already Have ✓

| BRD Requirement | Current Implementation | Status | Notes |
|-----------------|------------------------|--------|-------|
| **User Types & Roles** | Roles: Admin, Finance Officer, Customer Support, Auditor | ✓ Partial | BRD also needs **Mobile App User** role |
| **RBAC** | Permission-based access (users.*, roles.*, permissions.*, finance.*, support.*, audit.*) | ✓ Done | Extend with billing-specific permissions |
| **User Management** | UserController: CRUD, activate, deactivate, reset-password | ✓ Done | Users have staff_id, email, etc. |
| **Authentication** | JWT (login, register, change-password), default password, employment_status check | ✓ Done | |
| **Subscription Types** | SubscriptionType model: name, price, billing_cycle, duration_days, features | ✓ Partial | billing_cycle: monthly/quarterly/yearly → add **weekly** |
| **Email Notifications** | WelcomeUserMail (default password on registration) | ✓ Partial | Extend for payment/subscription emails |
| **API Structure** | REST API, versioned (v1), Swagger docs | ✓ Done | |
| **Seeder/Commands** | RoleSeeder, PermissionSeeder, CreateAdmin, SyncPermissions | ✓ Done | |

### 2.2 What Is Missing or Different ✗

| BRD Requirement | Gap | Priority |
|-----------------|-----|----------|
| **User Billing Profile** | No billing_profiles table; BRD: user_id, phone, email, status (Active/Expired/Suspended) | **P0** |
| **Billing Profile Management** | No API to create/update billing profiles, link to users | **P0** |
| **Subscription Billing** | No subscriptions per user; no weekly/monthly/yearly validity; no renewal reminders | **P0** |
| **Pay-Per-View (PPV)** | No PPV model, pricing, or access rules | **P0** |
| **Advertisement Billing** | No adverts model (video vs still, format, size, comment) | **P1** |
| **Pricing & Promotions** | No category-based pricing, discounts, or free trials | **P1** |
| **GePG Integration** | No GePG client; no control number generation; no payment initiation | **P0** |
| **Payment Processing** | No payments table; no success/fail/pending handling; no retry | **P0** |
| **Invoices & Receipts** | No invoices/receipts; no PDF generation; no history API | **P0** |
| **Refunds & Adjustments** | No refunds; no finance approval workflow; no audit log | **P1** |
| **Notifications** | Only welcome email; BRD: payment success/fail, expiry reminders, refunds; SMS + Email + In-App | **P1** |
| **Reports & Analytics** | No revenue, transaction, subscription, user history, or reconciliation reports | **P1** |
| **Mobile App User** | Roles are staff-oriented; need distinct **Mobile App User** for consumers | **P0** |
| **Billing Process Flow** | No flow: login → select content → billing → GePG → payment → unlock content | **P0** |

---

## 3. Implementation Phases

### Phase 1: Foundation (Billing Profiles, Subscriptions, Payments)

**Goal:** Support user billing profiles, subscription types, and basic payment flow (including GePG).

#### 1.1 Database & Models

| # | Task | Details |
|---|------|---------|
| 1.1.1 | **Migration: `billing_profiles`** | user_id (FK), phone_number, email, status (enum: active, expired, suspended). Ensure unique constraint per user if one profile per user. |
| 1.1.2 | **Model: `BillingProfile`** | Relations: `user`. Scopes: `active`, `expired`, `suspended`. |
| 1.1.3 | **Migration: `subscriptions`** | user_id, billing_profile_id, subscription_type_id, status (active/expired/cancelled), start_date, end_date, payment_id (nullable). |
| 1.1.4 | **Model: `Subscription`** | Relations: `user`, `billingProfile`, `subscriptionType`, `payment`. Methods: `isActive()`, `isExpired()`. |
| 1.1.5 | **Migration: `payments`** | user_id, billing_profile_id, amount, currency, status (pending/success/failed), payment_method (mobile_money, bank, card), gepg_control_number, gepg_reference, gepg_response (JSON), metadata (JSON), paid_at. |
| 1.1.6 | **Model: `Payment`** | Relations: `user`, `billingProfile`. Scopes: `success`, `failed`, `pending`. |
| 1.1.7 | **Migration: `invoices`** | user_id, billing_profile_id, payment_id, invoice_number (unique), amount, status, due_date, issued_at. |
| 1.1.8 | **Model: `Invoice`** | Relations: `user`, `billingProfile`, `payment`. |
| 1.1.9 | **Migration: `receipts`** | payment_id, invoice_id, receipt_number (unique), amount, issued_at. |
| 1.1.10 | **Model: `Receipt`** | Relations: `payment`, `invoice`. |

#### 1.2 Subscription Types (Align with BRD)

| # | Task | Details |
|---|------|---------|
| 1.2.1 | **Update `subscription_types`** | Add `billing_cycle` = weekly \| monthly \| yearly. Add `duration_days` derived from cycle (7, 30, 365). Ensure seed data has weekly/monthly/yearly plans. |
| 1.2.2 | **SubscriptionTypeController** | Already exists; ensure filtering by `billing_cycle` and `is_active`. |

#### 1.3 Billing Profile API

| # | Task | Details |
|---|------|---------|
| 1.3.1 | **BillingProfileController** | CRUD; create profile on user registration (or first billing action). Fields: user_id, phone_number, email, status. |
| 1.3.2 | **Routes** | `GET/POST /billing-profiles`, `GET/PUT /billing-profiles/{id}`. Permission: `billing-profiles.*`. |
| 1.3.3 | **Policies / Validation** | User can only access own billing profile (for Mobile App User); Admin/Finance can manage all. |

#### 1.4 GePG Integration

| # | Task | Details |
|---|------|---------|
| 1.4.1 | **GePG Service** | `App\Services\GePGService`. Methods: `requestControlNumber(amount, reference, description)`, `validatePayment(controlNumber)`. Use HTTP client to call GePG APIs (configurable base URL, credentials). |
| 1.4.2 | **Config** | `config/gepg.php`: base_url, client_id, api_key, callback_url, etc. |
| 1.4.3 | **Control Number Generation** | Per BRD: unique control number per transaction. Store in `payments.gepg_control_number`. |
| 1.4.4 | **Webhook / Callback** | Endpoint for GePG to send payment confirmation. Update `payments.status`, create invoice/receipt, extend subscription or grant PPV access. |

#### 1.5 Payment Flow API

| # | Task | Details |
|---|------|---------|
| 1.5.1 | **PaymentController** | `POST /payments/initiate`: create payment (pending), call GePG for control number, return control number + payment channels info to client. |
| 1.5.2 | **PaymentController** | `GET /payments/{id}`: status check. `POST /payments/{id}/retry`: retry failed payments (per BRD). |
| 1.5.3 | **SubscriptionController** | `POST /subscriptions`: create subscription (e.g. after payment success); set start_date, end_date from subscription_type. |
| 1.5.4 | **Access Control** | Middleware or service: “Can user X access content Y?” – check active subscription or PPV purchase. |

#### 1.6 Invoices & Receipts

| # | Task | Details |
|---|------|---------|
| 1.6.1 | **InvoiceController** | `GET /invoices`, `GET /invoices/{id}`. Auto-create invoice when payment succeeds. |
| 1.6.2 | **ReceiptController** | `GET /receipts`, `GET /receipts/{id}`. Auto-create receipt on payment success. |
| 1.6.3 | **PDF Export** | Use `barryvdh/laravel-dompdf` or similar. `GET /invoices/{id}/pdf`, `GET /receipts/{id}/pdf`. |
| 1.6.4 | **Payment History** | `GET /users/me/billing-history` or `GET /billing-profiles/{id}/payments` (transactions, invoices, receipts). |

---

### Phase 2: Billing Models (PPV, Adverts, Pricing)

**Goal:** Implement Pay-Per-View, Advertisement billing, and configurable pricing.

#### 2.1 Content Categories & Pricing

| # | Task | Details |
|---|------|---------|
| 2.1.1 | **Migration: `content_categories`** | id, name, slug, description, type (free, subscription, ppv, advert). |
| 2.1.2 | **Migration: `pricing_rules`** | content_category_id, model (subscription, ppv, advert), amount, currency, duration_minutes (for PPV), is_active. |
| 2.1.3 | **Models** | `ContentCategory`, `PricingRule`. |
| 2.1.4 | **PricingController** | CRUD for categories and pricing rules. Admin/Finance only. |

#### 2.2 Pay-Per-View

| # | Task | Details |
|---|------|---------|
| 2.2.1 | **Migration: `ppv_purchases`** | user_id, content_id (or content_category_id), payment_id, access_starts_at, access_expires_at, status. |
| 2.2.2 | **Model: `PpvPurchase`** | Relations: user, payment. Method: `isAccessActive()`. |
| 2.2.3 | **PPV Flow** | User selects PPV content → initiate payment → GePG → on success create `ppv_purchases`, set access window. |
| 2.2.4 | **Access Check** | Extend access logic: subscription **or** valid PPV purchase. |

#### 2.3 Advertisement Billing

| # | Task | Details |
|---|------|---------|
| 2.3.1 | **Migration: `adverts`** | user_id, type (video, still_picture), format (e.g. mp4, png), size_bytes, comment, status, pricing_rule_id, payment_id, published_at, expires_at. |
| 2.3.2 | **Model: `Advert`** | Validation: video > 4MB; still picture PNG >= 1MB (store metadata; actual files in storage or CMS). |
| 2.3.3 | **AdvertController** | Create advert (with form), attach pricing; on payment success, set published_at, expires_at. |
| 2.3.4 | **Access** | “Advert option”: user can view status of adverts (own adverts, or public list based on BRD). |

#### 2.4 Promotions (Optional)

| # | Task | Details |
|---|------|---------|
| 2.4.1 | **Migration: `promotions`** | code, type (discount, free_trial), value, valid_from, valid_until, usage_limit. |
| 2.4.2 | **PromotionService** | Validate code, apply discount or trial to subscription/PPV. |

---

### Phase 3: Notifications, Refunds, Reports

**Goal:** Notifications (SMS, Email, In-App), refunds with approval, and reporting.

#### 3.1 Notifications

| # | Task | Details |
|---|------|---------|
| 3.1.1 | **NotificationService** | Single entry point: `notifyPaymentSuccess()`, `notifyPaymentFailure()`, `notifySubscriptionExpiryReminder()`, `notifyRefundConfirmation()`. |
| 3.1.2 | **Channels** | **Email:** Use existing Mail + new Mailables (e.g. `PaymentSuccessMail`, `SubscriptionExpiryMail`). **SMS:** Integrate provider (e.g. Twilio, Africa’s Talking) – configurable. **In-App:** Store in `notifications` table (Laravel notifications) and expose via API for mobile app. |
| 3.1.3 | **Events/Listeners** | On payment success → send payment success (Email + SMS + In-App), create invoice/receipt. On subscription expiry approaching → send reminder. On refund → send refund confirmation. |
| 3.1.4 | **Queues** | Use Laravel queues for sending emails/SMS so API responds quickly. |

#### 3.2 Refunds & Adjustments

| # | Task | Details |
|---|------|---------|
| 3.2.1 | **Migration: `refunds`** | payment_id, amount, type (full, partial), status (pending, approved, rejected), requested_by, approved_by (Finance), reason, notes, created_at, updated_at. |
| 3.2.2 | **RefundController** | Create refund request → status pending. Finance: approve/reject. All changes logged (audit log). |
| 3.2.3 | **Adjustments** | Log all adjustments (refunds, manual corrections) with reason and user id in `audit_logs` or `adjustments` table. |

#### 3.3 Reports & Analytics

| # | Task | Details |
|---|------|---------|
| 3.3.1 | **ReportController** | Endpoints: `GET /reports/revenue?period=daily|weekly|monthly`, `GET /reports/transactions` (success vs failure), `GET /reports/subscriptions` (active, expired), `GET /reports/user-payment-history?user_id=`, `GET /reports/reconciliation` (GePG vs system). |
| 3.3.2 | **Export** | PDF, Excel, CSV via Laravel Excel / DomPDF. Permission: `reports.export` or `finance.view`. |
| 3.3.3 | **Reconciliation** | Compare GePG transaction list with `payments` table; highlight mismatches. |

---

### Phase 4: User Types, Access Control, NFRs

**Goal:** Mobile App User, clear separation of concerns, and non-functional requirements.

#### 4.1 Mobile App User & Billing Flow

| # | Task | Details |
|---|------|---------|
| 4.1.1 | **Role: Mobile App User** | Add to RoleSeeder. Permissions: e.g. `billing-profiles.view`, `billing-profiles.update` (own), `subscriptions.view`, `payments.initiate`, `invoices.view`, `receipts.view`, `content.access` (logical). |
| 4.1.2 | **Registration** | BRD: “User logs in to Nyumbani App.” Support either (a) existing mobile app auth (e.g. OAuth) or (b) email/password registration in backend. Create **billing profile** on first billing-related action if not exists. |
| 4.1.3 | **Billing Flow** | Implement high-level flow: Login → Select content (free vs paid) → Select billing (Subscription / PPV / Advert) → Request control number → User pays via Mobile Money / Bank → GePG callback → Validate → Unlock access → Create invoice/receipt → Store for reconciliation. |

#### 4.2 Access Control & Middleware

| # | Task | Details |
|---|------|---------|
| 4.2.1 | **Content Access Middleware** | Check subscription active OR PPV purchase valid for requested content. Return 403 with clear message if not. |
| 4.2.2 | **Subscription Expiry** | Scheduled job: mark expired subscriptions, optionally suspend billing profile status. Restrict access accordingly. |
| 4.2.3 | **Renewal Reminders** | Job: X days before end_date, send reminder (use NotificationService). |

#### 4.3 Non-Functional Requirements

| # | Task | Details |
|---|------|---------|
| 4.3.1 | **Performance** | Payment confirmation within 5 seconds: optimize GePG client, use async where possible (e.g. webhook). Cache subscription/PPV access checks per user session if needed. |
| 4.3.2 | **Security** | HTTPS only; encrypt sensitive fields (e.g. GePG tokens); follow PCI-DSS–aligned practices (no raw card data if you use card channel via GePG). RBAC already in place; extend to all new resources. |
| 4.3.3 | **Availability** | 99.5% uptime: use queue workers, robust DB, and redundancy for GePG calls (retry, circuit breaker). |
| 4.3.4 | **Audit Trails** | Log critical actions (payments, refunds, adjustments, role changes). Use `audit_logs` table or package like `owen-it/laravel-auditing`. |
| 4.3.5 | **Backups & DR** | Automated DB backups; document restore procedure. |

---

## 4. Suggested Order of Implementation

1. **Phase 1.1** – Billing profiles, subscriptions, payments, invoices, receipts (DB + models).
2. **Phase 1.2–1.3** – Subscription types alignment, BillingProfile API.
3. **Phase 1.4–1.5** – GePG service, control number, callback; Payment + Subscription APIs.
4. **Phase 1.6** – Invoices & receipts API + PDF.
5. **Phase 2** – PPV, Adverts, pricing rules (and optionally promotions).
6. **Phase 3** – Notifications, refunds, reports.
7. **Phase 4** – Mobile App User, billing flow, access control, NFRs.

---

## 5. New Permissions to Add

Run `permissions:sync` after adding routes, or add manually:

| Permission | Module | Used By |
|------------|--------|---------|
| `billing-profiles.view` | billing | Admin, Finance, Mobile App User (own) |
| `billing-profiles.create` | billing | Admin, Finance |
| `billing-profiles.update` | billing | Admin, Finance, Mobile App User (own) |
| `subscriptions.view` | billing | Admin, Finance, Mobile App User (own) |
| `subscriptions.create` | billing | System / Webhook |
| `payments.initiate` | billing | Mobile App User, Finance |
| `payments.view` | billing | Admin, Finance, Customer Support, Mobile App User (own) |
| `invoices.view` | billing | Admin, Finance, Mobile App User (own) |
| `receipts.view` | billing | Same as invoices |
| `refunds.create` | billing | Finance |
| `refunds.approve` | billing | Finance |
| `reports.revenue` | reports | Admin, Finance, Auditor |
| `reports.transactions` | reports | Admin, Finance, Auditor |
| `reports.subscriptions` | reports | Admin, Finance, Auditor |
| `reports.reconciliation` | reports | Admin, Finance |
| `reports.export` | reports | Admin, Finance, Auditor |
| `content.access` | content | Middleware (subscription / PPV check) |

---

## 6. Configuration / Environment

- **GePG:** `GEPG_BASE_URL`, `GEPG_CLIENT_ID`, `GEPG_API_KEY`, `GEPG_CALLBACK_URL`.
- **SMS:** `SMS_PROVIDER`, `SMS_API_KEY`, etc. (e.g. Africa’s Talking).
- **App URL:** For invoice/receipt links and in-app deep links.

---

## 7. Out of Scope (per BRD)

- CMS, video streaming, full accounting/ERP, TRA integration.  
- Keep these separate; only integrate via APIs or webhooks where needed.

---

## 8. Risks & Mitigation (from BRD)

| Risk | Mitigation |
|------|------------|
| Payment failures | Retry API + `payments.retry`; alerts via NotificationService. |
| GePG API downtime | Retry with backoff; queue payment confirmation checks; alert ops. |
| Fraud | Transaction monitoring, audit logs, optional future fraud checks. |
| Data breaches | Encryption, RBAC, secure APIs, audit trails. |

---

## 9. Acceptance Criteria Checklist (BRD)

- [ ] End-to-end payment through GePG (initiate → pay → callback → confirm).
- [ ] Accurate transaction and reconciliation records (payments, invoices, receipts).
- [ ] Secure handling of user and financial data (RBAC, encryption, audit).
- [ ] Reports approved by Finance (revenue, transactions, subscriptions, reconciliation, export).

---

## 10. Summary

| Phase | Focus | Deliverables |
|-------|--------|--------------|
| **1** | Billing profiles, subscriptions, payments, GePG, invoices/receipts | Core billing flow, control numbers, PDFs |
| **2** | PPV, Adverts, pricing, promotions | Multiple billing models |
| **3** | Notifications, refunds, reports | Operations and compliance |
| **4** | Mobile App User, access control, NFRs | Production-ready, BRD-aligned system |

Use this plan as a roadmap: implement phase by phase, add tests and docs as you go, and re-run `permissions:sync` (and RoleSeeder if you add Mobile App User) so roles and permissions stay in sync with the BRD.
