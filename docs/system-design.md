# Cafe Marahuyo Inventory System — System Design

This document covers sections 7–11 of the final documentation: system requirements, data flow diagrams, use case diagram, entity-relationship diagram and user interface design. Everything here matches the code on the `inventory-system` branch. Sections 1–6, 12 and 13 (title and group members, background, problem statement, objectives, scope, stakeholders, conclusion, references) still need the group's own write-up.

The diagrams are written in Mermaid, so GitHub draws them when you open this file. Ready-made PNG versions for the PDF are in [`docs/diagrams/`](diagrams/): `context-diagram.png`, `level-0-dfd.png`, `use-case-diagram.png` and `erd.png`.

---

## 7. System requirements

### 7.1 Functional requirements

| ID | Requirement |
|---|---|
| FR-01 | Users sign in with a username and password. Five failed attempts lock the account for 15 minutes. |
| FR-02 | The system supports three roles: administrator, inventory manager and staff, each with different permissions. |
| FR-03 | Inventory managers can add, edit, archive and restore items (SKU, name, category, main supplier, unit, unit cost, reorder level). |
| FR-04 | Inventory managers can maintain categories and suppliers. Records in use cannot be deleted. |
| FR-05 | Any signed-in user can record a stock in. Each stock in creates a batch with its own quantity, unit cost, supplier, reference number and expiration date. |
| FR-06 | Any signed-in user can record a stock out with a reason (used, sold, spoiled, expired, damaged, returned to supplier, count correction). Stock is taken from the batch that expires first. |
| FR-07 | Stock out is refused when the quantity is larger than the stock on hand. |
| FR-08 | Every stock change is logged with the date, user, quantity before and after, value and notes. |
| FR-09 | The dashboard shows inventory value, usage, deliveries and waste for the last 7 days compared with the 7 days before, a stock-flow chart with period comparison, stock health, value by category and the most used items. |
| FR-10 | The system lists items at or below their reorder level with days of stock left and a suggested order quantity, and batches that expire within 7 days. |
| FR-11 | Users can search, filter, sort and page through items and stock movements. |
| FR-12 | Users can export the inventory and the filtered movement log as CSV files. |
| FR-13 | Administrators can create users, change roles, disable accounts and reset passwords. Users can change their own password. |

### 7.2 Non-functional requirements

| Area | Requirement and how it is met |
|---|---|
| Security | Passwords stored as bcrypt hashes; CSRF tokens on every change; session cookies are HttpOnly and SameSite; sessions expire after 120 idle minutes; the web app's database login can only execute stored procedures. |
| Data integrity | Stock procedures run in transactions with row locks (`UPDLOCK, HOLDLOCK`), so simultaneous stock outs cannot push stock below zero. Check constraints keep quantities non-negative. |
| Auditability | Items are archived, never deleted, so the movement history is always complete. |
| Usability | Works on desktop, tablet and phone; pre-filled forms (last cost, supplier, suggested quantity); stock before/after preview; plain-language error messages from the database. |
| Performance | Lists are paged in SQL (`OFFSET … FETCH`); dashboard figures are computed by stored procedures in one round trip each; indexes on movement date and item. |
| Maintainability | All business rules live in stored procedures; setup scripts are idempotent and re-applied on each start. |
| Portability | Runs in Docker on macOS (Apple silicon and Intel), Windows and Linux. No internet connection is needed after the first build (fonts, icons and charts are bundled). |

### 7.3 Hardware and software

| | Requirement |
|---|---|
| Computer | Mac with Apple silicon or Intel, 8 GB RAM or more, 10 GB free disk space |
| Operating system | A current macOS version supported by Docker Desktop |
| Container platform | Docker Desktop 4.x with at least 4 GB memory; on Apple silicon, Rosetta emulation turned on |
| Database | Microsoft SQL Server 2022 Developer edition (container image `mcr.microsoft.com/mssql/server:2022-latest`) |
| Web server | PHP 8.4 with Apache, Microsoft ODBC Driver 18 for SQL Server, `pdo_sqlsrv` 5.13.3 |
| Front end | HTML5, CSS3 and JavaScript without a framework; Chart.js 4.6 for charts |
| Client devices | Any current browser (Chrome, Safari, Edge, Firefox) on a computer, tablet or phone on the same network |

---

## 8. Data flow diagrams

### 8.1 Context diagram

```mermaid
flowchart LR
    staff["Staff"]
    manager["Inventory manager"]
    admin["Administrator"]
    supplier["Supplier"]
    sys(("0<br/>Cafe Marahuyo<br/>Inventory System"))

    supplier -- "delivery receipt: items, quantity, cost, expiry" --> sys
    staff -- "sign-in details, stock in and stock out entries" --> sys
    sys -- "stock levels, item details, alerts" --> staff
    manager -- "item, category and supplier details, stock entries" --> sys
    sys -- "dashboard, reorder and expiry alerts, CSV reports" --> manager
    admin -- "user accounts, roles, password resets" --> sys
    sys -- "user list, sign-in status, audit trail" --> admin
```

### 8.2 Level 0 DFD

Inputs come in at the top and outputs leave at the bottom. Staff and Inventory manager appear twice to keep the lines from crossing.

```mermaid
flowchart TB
    admin["Administrator"]
    manager["Inventory manager"]
    staff["Staff"]
    supplier["Supplier"]

    p1(("1.0<br/>Sign in and<br/>manage users"))
    p2(("2.0<br/>Maintain items,<br/>categories,<br/>suppliers"))
    p4(("4.0<br/>Record<br/>stock out"))
    p3(("3.0<br/>Record<br/>stock in"))

    d1[("D1 Users")]
    d2[("D2 Categories")]
    d3[("D3 Suppliers")]
    d4[("D4 Items")]
    d5[("D5 Stock batches")]
    d6[("D6 Stock movements")]

    p5(("5.0<br/>Monitor dashboard<br/>and alerts"))
    p6(("6.0<br/>Generate<br/>reports"))

    manager2["Inventory manager"]
    staff2["Staff"]

    admin -- "sign-in details, user accounts,<br/>roles, password resets" --> p1
    manager -- "sign-in details" --> p1
    staff -- "sign-in details" --> p1
    manager -- "item, category and<br/>supplier details" --> p2
    staff -- "quantity and reason" --> p4
    staff -- "stock-in entry" --> p3
    supplier -- "delivery receipt" --> p3

    p1 <-- "account and lockout status" --> d1
    p2 -- "categories" --> d2
    p2 -- "suppliers" --> d3
    p2 -- "item details" --> d4
    p4 -- "new quantity on hand" --> d4
    p4 <-- "batches, first expired first out" --> d5
    p4 -- "stock-out record" --> d6
    p3 -- "new quantity on hand" --> d4
    p3 -- "new batch" --> d5
    p3 -- "stock-in record" --> d6

    d4 -- "stock and reorder levels" --> p5
    d5 -- "expiry dates" --> p5
    d6 -- "usage, deliveries, waste" --> p5
    d4 -- "inventory snapshot" --> p6
    d6 -- "movement history" --> p6

    p5 -- "KPIs, charts,<br/>reorder and expiry alerts" --> manager2
    p5 -- "reorder and expiry alerts" --> staff2
    p6 -- "CSV reports" --> manager2
```

| Process | Stored procedures |
|---|---|
| 1.0 Authenticate and manage users | `usp_User_GetForLogin`, `usp_User_RecordLogin`, `usp_User_GetById`, `usp_User_GetPasswordHash`, `usp_User_List`, `usp_User_Create`, `usp_User_Update`, `usp_User_SetPassword` |
| 2.0 Maintain items, categories, suppliers | `usp_Item_Create`, `usp_Item_Update`, `usp_Item_SetArchived`, `usp_Item_List`, `usp_Item_Get`, `usp_Item_Options`, `usp_Category_*`, `usp_Supplier_*`, `usp_Lookup_Options` |
| 3.0 Record stock in (staff and inventory managers) | `usp_Stock_In` |
| 4.0 Record stock out (staff and inventory managers) | `usp_Stock_Out` |
| 5.0 Monitor dashboard and alerts | `usp_Dashboard_Summary`, `usp_Dashboard_Trend`, `usp_Dashboard_Breakdown`, `usp_Dashboard_Attention`, `usp_Movement_List` |
| 6.0 Generate reports | `usp_Report_Inventory`, `usp_Report_Movements` |

---

## 9. Use case diagram

Actors are on the left. An inventory manager can do everything staff can do, and an administrator can do everything an inventory manager can do.

```mermaid
flowchart LR
    staff(["Actor: Staff"])
    manager(["Actor: Inventory manager"])
    admin(["Actor: Administrator"])

    subgraph system["Cafe Marahuyo Inventory System"]
        direction TB
        uc1(["Sign in / sign out"])
        uc2(["Change own password"])
        uc3(["View dashboard and alerts"])
        uc4(["Search and filter inventory"])
        uc5(["View item details, batches and history"])
        uc6(["Record stock in"])
        uc7(["Record stock out"])
        uc8(["View stock movement log"])
        uc9(["Export CSV reports"])
        uc10(["Add, edit, archive items"])
        uc11(["Manage categories"])
        uc12(["Manage suppliers"])
        uc13(["Manage user accounts"])
        uc14(["Reset user passwords"])
        uc15(["Update stock on hand and audit log"])
        uc16(["Pick batches, first expired first out"])
    end

    staff --- uc1 & uc2 & uc3 & uc4 & uc5 & uc6 & uc7 & uc8 & uc9
    manager --- uc10 & uc11 & uc12
    admin --- uc13 & uc14
    manager -. "inherits staff use cases" .-> staff
    admin -. "inherits manager use cases" .-> manager
    uc6 -. "«include»" .-> uc15
    uc7 -. "«include»" .-> uc15
    uc7 -. "«include»" .-> uc16
```

---

## 10. Entity-relationship diagram

```mermaid
erDiagram
    Users ||--o{ StockMovements : "records"
    Users |o--o{ Items : "creates / last updates"
    Categories ||--o{ Items : "groups"
    Suppliers |o--o{ Items : "main supplier of"
    Suppliers |o--o{ StockBatches : "delivers"
    Items ||--o{ StockBatches : "is stocked in"
    Items ||--o{ StockMovements : "moves in"
    StockBatches |o--o{ StockMovements : "created by stock in"
    StockMovements ||--o{ StockMovementBatches : "consumes"
    StockBatches ||--o{ StockMovementBatches : "is consumed by"

    Users {
        int UserId PK
        nvarchar Username UK
        nvarchar FullName
        varchar Role "admin, manager, staff"
        varchar PasswordHash "bcrypt"
        bit IsActive
        int FailedLoginCount
        datetime2 LockoutUntil
        datetime2 LastLoginAt
        datetime2 CreatedAt
    }
    Categories {
        int CategoryId PK
        nvarchar Name UK
        nvarchar Description
        char Color "hex colour for charts"
        datetime2 CreatedAt
    }
    Suppliers {
        int SupplierId PK
        nvarchar Name UK
        nvarchar ContactPerson
        nvarchar Phone
        nvarchar Email
        nvarchar Address
        bit IsActive
        datetime2 CreatedAt
    }
    Items {
        int ItemId PK
        varchar Sku UK
        nvarchar Name UK
        int CategoryId FK
        int SupplierId FK "nullable"
        nvarchar Unit
        decimal UnitCost "latest cost"
        int ReorderLevel
        int QuantityOnHand "sum of batch remaining"
        nvarchar Description
        bit IsArchived
        datetime2 CreatedAt
        int CreatedBy FK
        datetime2 UpdatedAt
        int UpdatedBy FK
    }
    StockBatches {
        int BatchId PK
        int ItemId FK
        int SupplierId FK "nullable"
        nvarchar ReferenceNo
        int QuantityReceived
        int QuantityRemaining
        decimal UnitCost
        date ExpirationDate "nullable"
        datetime2 ReceivedAt
    }
    StockMovements {
        bigint MovementId PK
        int ItemId FK
        int BatchId FK "stock in only"
        varchar MovementType "IN or OUT"
        nvarchar Reason
        int Quantity
        decimal UnitCost
        decimal TotalCost
        int QuantityBefore
        int QuantityAfter
        nvarchar ReferenceNo
        nvarchar Notes
        datetime2 MovementDate
        int UserId FK
        datetime2 CreatedAt
    }
    StockMovementBatches {
        bigint MovementId PK, FK
        int BatchId PK, FK
        int Quantity
        decimal UnitCost
    }
```

The view `vw_ItemStock` adds computed values per item: stock value (remaining batches × their unit cost), next expiry date, quantity expiring within 7 days, expired quantity and stock status (`ok`, `low`, `out`).

---

## 11. User interface design

The interface follows the visual direction of the [ERP – Inventory Management SaaS](https://www.behance.net/gallery/227592989/ERP-Inventory-Management-SaaS-for-ecommerce-business) case study on Behance, adapted for a café stock room:

- a narrow icon rail for navigation, with a badge showing how many items need reordering
- a light grey canvas with white cards and black primary buttons
- a KPI strip at the top of each page, with the change against the previous period
- segmented controls for status tabs and period switches, with live counts
- status pills with a coloured dot (in stock, low stock, out of stock, expiring)
- tables with sortable headers, row action menus and numbered pagination with a page-size selector
- dialogs that show the effect before saving (stock before and after)

| Screen | Screenshot |
|---|---|
| Sign in | ![Sign in](screenshots/01-sign-in.png) |
| Dashboard | ![Dashboard](screenshots/02-dashboard.png) |
| Inventory list | ![Inventory](screenshots/03-inventory.png) |
| Item details | ![Item details](screenshots/04-item-detail.png) |
| Stock in dialog | ![Stock in](screenshots/05-stock-in-dialog.png) |
| Stock out dialog | ![Stock out](screenshots/06-stock-out-dialog.png) |
| Stock movements | ![Stock movements](screenshots/07-stock-movements.png) |
| Suppliers | ![Suppliers](screenshots/08-suppliers.png) |
| Categories | ![Categories](screenshots/09-categories.png) |
| User accounts | ![User accounts](screenshots/10-user-accounts.png) |
| Phone: dashboard | ![Mobile dashboard](screenshots/11-mobile-dashboard.png) |
| Phone: inventory | ![Mobile inventory](screenshots/12-mobile-inventory.png) |
