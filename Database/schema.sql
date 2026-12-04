IF DB_ID(N'HarborSafe') IS NULL CREATE DATABASE HarborSafe;
GO
USE HarborSafe;
GO
IF OBJECT_ID(N'dbo.TrainingSessions', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.TrainingSessions
    (
        SessionId BIGINT IDENTITY(1,1) NOT NULL CONSTRAINT PK_TrainingSessions PRIMARY KEY,
        ScenarioName NVARCHAR(120) NOT NULL,
        VesselName NVARCHAR(120) NOT NULL,
        DurationSeconds DECIMAL(9,2) NOT NULL,
        MaxSpeedKnots DECIMAL(6,2) NOT NULL,
        Completed BIT NOT NULL,
        Score TINYINT NOT NULL,
        CreatedUtc DATETIME2(0) NOT NULL CONSTRAINT DF_TrainingSessions_CreatedUtc DEFAULT SYSUTCDATETIME(),
        CONSTRAINT CK_TrainingSessions_Duration CHECK (DurationSeconds >= 0),
        CONSTRAINT CK_TrainingSessions_Speed CHECK (MaxSpeedKnots >= 0),
        CONSTRAINT CK_TrainingSessions_Score CHECK (Score <= 100)
    );
    CREATE INDEX IX_TrainingSessions_CreatedUtc ON dbo.TrainingSessions(CreatedUtc DESC);
END;
GO
