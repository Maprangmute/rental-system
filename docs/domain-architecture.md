# Rental Room Management System Architecture

## Current Project

This repository started as a clean Laravel 13 skeleton. Existing reusable structure:

- Laravel default `User` model, database sessions, cache, queue tables.
- Blade + Vite + Tailwind CSS 4 pipeline.
- SQLite local development database from the Laravel installer.

There were no existing rental domain modules, controllers, policies, services, or views to preserve.

## Domain Model

Core lifecycle centers on `Contract`, with `Room` as the physical asset and `Tenant` as the primary renter.

- `Property` has many `Building`, `Floor`, and `Room`.
- `Building` belongs to `Property` and has many `Floor` and `Room`.
- `Floor` belongs to `Property` and optionally `Building`; it has many `Room`.
- `Room` belongs to property/building/floor and has contracts, meters, meter readings.
- `Tenant` has contracts and private document paths.
- `Contract` belongs to room and tenant; it snapshots rates copied from room defaults.
- `Occupant` belongs to contract.
- `Deposit` belongs to contract/tenant/room and has ledger transactions.
- `Meter` belongs to room.
- `MeterReading` belongs to room, contract, meter, and optionally recording user.
- `NumberSequence` provides atomic document numbers such as `CTR-2026-000001`.

## Phase 1 Tables

- `properties`: name, code, contact fields, active.
- `buildings`: property FK, name, code, active.
- `floors`: property FK, nullable building FK, name, level, active.
- `rooms`: property/building/floor FKs, room number/type, default rates, physical status, active, notes, soft deletes.
- `tenants`: identity/contact/private file paths, notes, soft deletes.
- `contracts`: contract number, room FK, tenant FK, rental type, dates, rate snapshots, due rules, prorate method, status, notes, soft deletes.
- `occupants`: contract FK, name, relationship, status, notes.
- `deposits`: contract/tenant/room FKs, required amount, status, notes.
- `deposit_transactions`: deposit FK, type, amount, transaction date, reference, notes, created_by FK, soft deletes.
- `meters`: room FK, type, serial, active, notes.
- `meter_readings`: room/contract/meter FKs, type, reading date, previous/current/usage/rate/amount, photo path, reset flag, initial flag, recorded_by FK.
- `number_sequences`: type, year, last_number with unique `(type, year)`.

## Enums

- RoomStatus: `VACANT`, `OCCUPIED`, `CLEANING`, `MAINTENANCE`, `INACTIVE`
- RentalType: `MONTHLY`, `DAILY`
- ContractStatus: `DRAFT`, `RESERVED`, `ACTIVE`, `EXPIRING`, `MOVE_OUT_PENDING`, `COMPLETED`, `CANCELLED`
- ProrateMethod: `FIXED_30`, `CALENDAR_DAYS`, `NO_PRORATE`
- MeterType: `ELECTRICITY`, `WATER`
- OccupantRelationship: `SPOUSE`, `CHILD`, `PARENT`, `RELATIVE`, `FRIEND`, `COWORKER`, `OTHER`
- OccupantStatus: `ACTIVE`, `INACTIVE`
- DepositTransactionType: `RECEIVED`, `DEDUCTION`, `REFUND`, `ADJUSTMENT`
- DepositStatus: `PENDING`, `PARTIAL`, `HELD`, `REFUNDED`, `CLOSED`

## Services

Implemented in Phase 1:

- `NumberSequenceService`: atomic yearly sequences.
- `UtilityCalculationService`: meter validation and DECIMAL-safe amount calculation.
- `DepositService`: receive deposit ledger transaction and balance calculations.
- `MoveInService`: transactional room-to-active-contract workflow.

Planned next phases:

- `RentCalculationService`
- `BillingService`
- `InvoiceService`
- `PaymentService`
- `PaymentAllocationService`
- `MoveOutSettlementService`
- `NotificationService`
- `SlipVerificationService`

## Route Structure

- `/`: work queue dashboard.
- `/rooms`: room list/create/edit/detail.
- `/tenants`: tenant list/create/edit/detail.
- `/move-ins/create`: move-in workflow.
- `/move-ins`: store move-in transaction.

Future route groups:

- `/meters/batch`
- `/billing/monthly`
- `/payments`
- `/move-outs`
- `/reports`
- `/settings`

## Main Screens

Phase 1:

- Dashboard work queue.
- Rooms index, create/edit, detail with contract/deposit/meter summary.
- Tenants index, create/edit, detail.
- Move-in form with tenant selection/creation, occupants, rates, deposit, due day, and initial meters.

## Business Rules

- Room status is physical only and must not include financial status.
- Contract copies rates from room defaults at creation and invoices must use contract snapshots later.
- A room cannot have more than one `ACTIVE` contract.
- Move-in is atomic: tenant, contract, occupants, deposit, initial meter, and room occupancy update commit together.
- Initial meter readings are marked and have zero usage/amount.
- Current meter reading must be greater than or equal to previous reading unless `meter_reset` is true.
- Money and meter values use DECIMAL, never float/double.
- Tenant documents/photos are stored as private storage paths, not public URLs.
- Deposit is a ledger and not rental revenue.

## Migration Implementation Order

1. Properties, buildings, floors.
2. Rooms.
3. Tenants.
4. Contracts.
5. Occupants.
6. Deposits and deposit transactions.
7. Meters and meter readings.
8. Number sequences.
9. Future financial modules: billing cycles/drafts, invoices/items, payments/allocations/submissions, receipts.
10. Future operational modules: move-out settlements, damage, maintenance, notifications, audit logs, reports.
