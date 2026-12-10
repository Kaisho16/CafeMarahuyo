/* =====================================================================
   Cafe Marahuyo Inventory System
   03_security.sql — least-privilege login for the PHP application

   The application login may only EXECUTE objects in the dbo schema.
   It has no direct SELECT/INSERT/UPDATE/DELETE rights on tables, so
   every read and write has to go through the stored procedures.

   Scripting variables: DB_NAME, APP_DB_USER, APP_DB_PASSWORD
   (the password must not contain single quotes).
   ===================================================================== */
SET NOCOUNT ON;
GO

USE [master];
GO

DECLARE @Sql NVARCHAR(MAX);
IF NOT EXISTS (SELECT 1 FROM sys.server_principals WHERE name = N'$(APP_DB_USER)')
BEGIN
    SET @Sql = N'CREATE LOGIN ' + QUOTENAME(N'$(APP_DB_USER)')
             + N' WITH PASSWORD = N''$(APP_DB_PASSWORD)'', CHECK_POLICY = ON, CHECK_EXPIRATION = OFF, DEFAULT_DATABASE = '
             + QUOTENAME(N'$(DB_NAME)') + N';';
    EXEC (@Sql);
    PRINT 'Created login $(APP_DB_USER)';
END
ELSE
BEGIN
    -- Keep the password in sync with .env when it changes.
    SET @Sql = N'ALTER LOGIN ' + QUOTENAME(N'$(APP_DB_USER)') + N' WITH PASSWORD = N''$(APP_DB_PASSWORD)'';';
    EXEC (@Sql);
    PRINT 'Updated login $(APP_DB_USER)';
END
GO

USE [$(DB_NAME)];
GO

IF USER_ID(N'$(APP_DB_USER)') IS NULL
BEGIN
    DECLARE @Sql NVARCHAR(MAX) = N'CREATE USER ' + QUOTENAME(N'$(APP_DB_USER)') + N' FOR LOGIN ' + QUOTENAME(N'$(APP_DB_USER)') + N';';
    EXEC (@Sql);
END
GO

GRANT EXECUTE ON SCHEMA::dbo TO [$(APP_DB_USER)];
GO

PRINT 'Application login can execute stored procedures only.';
GO
