using System.Data;
using Microsoft.Data.SqlClient;

var builder = WebApplication.CreateBuilder(args);
// Default port, used only when no URL is configured (launch profile, ASPNETCORE_URLS or --urls).
if (string.IsNullOrEmpty(builder.Configuration["urls"]))
    builder.WebHost.UseUrls("http://localhost:5080");

var allowedOrigins = new List<string> { "http://localhost:5500", "http://127.0.0.1:5500" };
// Browsers send Origin "null" for pages opened from disk (file://). Allow it for local development only.
if (builder.Environment.IsDevelopment()) allowedOrigins.Add("null");
builder.Services.AddCors(options => options.AddDefaultPolicy(policy =>
    policy.WithOrigins([.. allowedOrigins]).AllowAnyHeader().AllowAnyMethod()));
builder.Services.AddSingleton<SessionRepository>();
var app = builder.Build();
app.UseCors();

app.MapGet("/health", async (SessionRepository repository, CancellationToken ct) =>
{
    try { await repository.CheckConnectionAsync(ct); return Results.Ok(new { status = "ok", database = "connected" }); }
    catch { return Results.Problem("Database connection failed.", statusCode: 503); }
});

app.MapGet("/api/sessions", async (int? take, SessionRepository repository, CancellationToken ct) =>
    Results.Ok(await repository.GetRecentAsync(Math.Clamp(take ?? 20, 1, 100), ct)));

app.MapGet("/api/sessions/{id:long}", async (long id, SessionRepository repository, CancellationToken ct) =>
    await repository.GetByIdAsync(id, ct) is { } session ? Results.Ok(session) : Results.NotFound());

app.MapPost("/api/sessions", async (CreateSessionRequest request, SessionRepository repository, CancellationToken ct) =>
{
    var errors = request.Validate();
    if (errors.Count > 0) return Results.ValidationProblem(errors);
    var id = await repository.CreateAsync(request, ct);
    return Results.Created($"/api/sessions/{id}", new { sessionId = id });
});
app.Run();

public sealed record CreateSessionRequest(string ScenarioName, string VesselName, decimal DurationSeconds,
    decimal MaxSpeedKnots, bool Completed, byte Score)
{
    public Dictionary<string, string[]> Validate()
    {
        var errors = new Dictionary<string, string[]>();
        if (string.IsNullOrWhiteSpace(ScenarioName) || ScenarioName.Length > 120) errors[nameof(ScenarioName)] = ["Required; max 120 characters."];
        if (string.IsNullOrWhiteSpace(VesselName) || VesselName.Length > 120) errors[nameof(VesselName)] = ["Required; max 120 characters."];
        if (DurationSeconds < 0 || DurationSeconds > 86400) errors[nameof(DurationSeconds)] = ["Must be between 0 and 86400 seconds."];
        if (MaxSpeedKnots < 0 || MaxSpeedKnots > 100) errors[nameof(MaxSpeedKnots)] = ["Must be between 0 and 100 knots."];
        if (Score > 100) errors[nameof(Score)] = ["Must be between 0 and 100."];
        return errors;
    }
}

public sealed record TrainingSession(long SessionId, string ScenarioName, string VesselName,
    decimal DurationSeconds, decimal MaxSpeedKnots, bool Completed, byte Score, DateTime CreatedUtc);

public sealed class SessionRepository(IConfiguration configuration)
{
    private readonly string connectionString = configuration.GetConnectionString("HarborSafe")
        ?? throw new InvalidOperationException("Connection string 'HarborSafe' is not configured.");

    public async Task CheckConnectionAsync(CancellationToken ct)
    {
        await using var connection = new SqlConnection(connectionString);
        await connection.OpenAsync(ct);
    }

    public async Task<long> CreateAsync(CreateSessionRequest request, CancellationToken ct)
    {
        const string sql = """
            INSERT INTO dbo.TrainingSessions (ScenarioName, VesselName, DurationSeconds, MaxSpeedKnots, Completed, Score)
            OUTPUT INSERTED.SessionId
            VALUES (@ScenarioName, @VesselName, @DurationSeconds, @MaxSpeedKnots, @Completed, @Score);
            """;
        await using var connection = new SqlConnection(connectionString);
        await connection.OpenAsync(ct);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@ScenarioName", SqlDbType.NVarChar, 120).Value = request.ScenarioName.Trim();
        command.Parameters.Add("@VesselName", SqlDbType.NVarChar, 120).Value = request.VesselName.Trim();
        command.Parameters.Add("@DurationSeconds", SqlDbType.Decimal).Value = request.DurationSeconds;
        command.Parameters.Add("@MaxSpeedKnots", SqlDbType.Decimal).Value = request.MaxSpeedKnots;
        command.Parameters.Add("@Completed", SqlDbType.Bit).Value = request.Completed;
        command.Parameters.Add("@Score", SqlDbType.TinyInt).Value = request.Score;
        return Convert.ToInt64(await command.ExecuteScalarAsync(ct));
    }

    public async Task<IReadOnlyList<TrainingSession>> GetRecentAsync(int take, CancellationToken ct)
    {
        const string sql = """
            SELECT TOP (@Take) SessionId, ScenarioName, VesselName, DurationSeconds, MaxSpeedKnots, Completed, Score, CreatedUtc
            FROM dbo.TrainingSessions ORDER BY CreatedUtc DESC, SessionId DESC;
            """;
        var results = new List<TrainingSession>();
        await using var connection = new SqlConnection(connectionString);
        await connection.OpenAsync(ct);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@Take", SqlDbType.Int).Value = take;
        await using var reader = await command.ExecuteReaderAsync(CommandBehavior.SequentialAccess, ct);
        while (await reader.ReadAsync(ct)) results.Add(ReadSession(reader));
        return results;
    }

    public async Task<TrainingSession?> GetByIdAsync(long sessionId, CancellationToken ct)
    {
        const string sql = """
            SELECT SessionId, ScenarioName, VesselName, DurationSeconds, MaxSpeedKnots, Completed, Score, CreatedUtc
            FROM dbo.TrainingSessions WHERE SessionId = @SessionId;
            """;
        await using var connection = new SqlConnection(connectionString);
        await connection.OpenAsync(ct);
        await using var command = new SqlCommand(sql, connection);
        command.Parameters.Add("@SessionId", SqlDbType.BigInt).Value = sessionId;
        await using var reader = await command.ExecuteReaderAsync(CommandBehavior.SequentialAccess, ct);
        return await reader.ReadAsync(ct) ? ReadSession(reader) : null;
    }

    private static TrainingSession ReadSession(SqlDataReader reader) =>
        new(reader.GetInt64(0), reader.GetString(1), reader.GetString(2),
            reader.GetDecimal(3), reader.GetDecimal(4), reader.GetBoolean(5), reader.GetByte(6),
            // SQL Server returns DATETIME2 without a kind; mark it UTC so JSON carries a 'Z' suffix.
            DateTime.SpecifyKind(reader.GetDateTime(7), DateTimeKind.Utc));
}
