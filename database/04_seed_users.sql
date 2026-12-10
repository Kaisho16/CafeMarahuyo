/* =====================================================================
   Cafe Marahuyo Inventory System
   04_seed_users.sql — default accounts (only when the Users table is empty)

   Default sign-ins (change these passwords after the first login):
     admin   / Admin@2026    — Administrator (everything, incl. user accounts)
     manager / Manager@2026  — Inventory manager (items, suppliers, categories, stock)
     staff   / Staff@2026    — Staff (view inventory, record stock in/out)
   Hashes are bcrypt ($2y$) as produced by PHP password_hash().
   ===================================================================== */
USE [$(DB_NAME)];
GO
SET NOCOUNT ON;

IF EXISTS (SELECT 1 FROM dbo.Users)
BEGIN
    PRINT 'Users already exist — default accounts not created.';
    RETURN;
END

INSERT dbo.Users (Username, FullName, Role, PasswordHash)
VALUES
    (N'admin',   N'Cafe Administrator', 'admin',   '$2y$11$oaEAutKXO4W5lL5AC/cAcO.wY4PtrzEHc6WkqCENdf89LVXYTdcs6'),
    (N'manager', N'Inventory Manager',  'manager', '$2y$11$aRermtNg1DYKHKIMtsExSu6mVtyqHYrPSAT1R0slnNkQ3zJ2u3/di'),
    (N'staff',   N'Counter Staff',      'staff',   '$2y$11$c46R6o9JxEbjhJIvtWeFyufZkXrMOBzEqJfzkF5iz/0vKmQgHHOM6');

PRINT 'Default accounts created: admin, manager, staff.';
GO
