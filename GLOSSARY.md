# PB Transport Operations & Accounting

Operational fleet scheduling, partner sub-rental procurement, and double-entry financial accounting for Putra Bali Transport at Sanur Garage, Bali.

## Rental & Pricing

**Customer**:
A person or organization that books one or more vehicles under a **Rental Contract**, identified by a verified ID number, WhatsApp contact, and **Address**.
_Avoid_: Guest, client, buyer, hotel guest

**Address**:
The primary residential or office street address of a **Customer**.
_Avoid_: Hotel address, stay address, lodging location

**Fleet Category**:
A vehicle class defined by passenger seat capacity and a base **Hourly Rate** (such as Avanza/Xenia, Innova Reborn, or HiAce Commuter).
_Avoid_: Car tier, vehicle group

**Hourly Rate**:
The rental price charged per vehicle for each billable hour of a **Rental Contract**.
_Avoid_: Daily rate, flat day tariff

**Rental Contract**:
An agreement binding PB Transport to provide vehicles of a **Fleet Category** to a **Customer** for a scheduled start-to-end window billed by **Hourly Rate**, progressing through `AWAITING_DP`, `CONFIRMED`, `IN_TRIP`, `RETURNED`, and `CLOSED`, or terminating early as `CANCELLED`.
_Avoid_: Booking ticket, cart, reservation draft

**Contract Cancellation**:
The early termination of a **Rental Contract** prior to vehicle departure (`AWAITING_DP` or `CONFIRMED`), releasing reserved units, cancelling unreceived **Partner Sub-Rental PO** records, and reconciling any collected **Upfront Payment** via refund or cancellation fee recognition.
_Avoid_: Deletion, voiding

## Fleet & Crew

**Internal Vehicle**:
One of PB Transport's own garage vehicles tracked by license plate, current odometer, and a 5,000 KM periodic maintenance cycle.
_Avoid_: Asset car, company unit

**Official Driver**:
A permanent full-time driver employed by PB Transport (`PERMANENT`) eligible for **Trip SPK** assignment.
_Avoid_: Staff chauffeur, internal crew

**Freelance Driver**:
An on-call external driver (`FREELANCE`) contracted per trip when demand exceeds **Official Driver** availability.
_Avoid_: Casual driver, temp driver

**Inactive Driver**:
A former **Official Driver** or **Freelance Driver** who no longer works with PB Transport (`INACTIVE`), retained for historical **Trip SPK** auditability but excluded from new assignments and readiness counts.
_Avoid_: Deleted driver, archived user

**Trip SPK**:
The garage dispatch order (*Surat Perintah Kerja*) assigning a vehicle, an active driver (for chauffeured trips), departure/return inspections, and a single **Operational Advance**.
_Avoid_: Waybill, manifest

**Operational Advance**:
A single lump-sum cash disbursement given to the driver upon **Trip SPK** issuance to cover trip operating expenses (fuel, tolls, and parking).
_Avoid_: Split fuel and toll allowances, petty voucher

**Partner Sub-Rental PO**:
A B2B purchase order issued to an external rental vendor when requested units on a **Rental Contract** exceed available **Internal Vehicle** capacity.
_Avoid_: Vendor loan, external booking

## Billing & Accounting

**Upfront Payment**:
The initial payment verified to lock a **Rental Contract** (`CONFIRMED`), covering either a partial deposit (minimum 50% of contract value) or a **Full Upfront Payment** (100% of contract value).
_Avoid_: Down payment only, booking fee

**Full Upfront Payment**:
An **Upfront Payment** equal to 100% of the **Rental Contract** total, leaving zero remaining contract balance and allowing the **Customer Invoice** to post directly as `PAID` when no extra charges apply.
_Avoid_: Over-deposit, prepayment credit

**Customer Invoice**:
The formal billing document issued for a **Rental Contract** that reclassifies unearned **Upfront Payment** into earned rental revenue, records any extra charges or discounts, and tracks remaining accounts receivable until `PAID`.
_Avoid_: Receipt, bill
