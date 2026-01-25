using System.Globalization;
using System.Text;
using System.Text.Json;
using System.Xml.Linq;
using ExamApp.Data;
using ExamApp.Models;
using Microsoft.AspNetCore.Mvc;
using Microsoft.EntityFrameworkCore;

namespace ExamApp.Controllers.Api;

// API endpoints for table data, JSON export and XML import.
[ApiController]
[Route("api/exams")]
public class ExamsApiController : ControllerBase
{
    private readonly AppDbContext _db;
    private readonly IWebHostEnvironment _environment;

    public ExamsApiController(AppDbContext db, IWebHostEnvironment environment)
    {
        _db = db;
        _environment = environment;
    }

    // GET /api/exams?name=&date=&sort=&order=
    [HttpGet]
    public async Task<IActionResult> GetTable([FromQuery] string? name, [FromQuery] string? date, [FromQuery] string? sort, [FromQuery] string? order)
    {
        var query = _db.Exams.AsNoTracking();

        if (!string.IsNullOrWhiteSpace(name))
        {
            query = query.Where(exam =>
                exam.ExaminerName.Contains(name) ||
                exam.StudentName.Contains(name));
        }

        if (!string.IsNullOrWhiteSpace(date))
        {
            query = query.Where(exam => exam.ExamDate.ToString("yyyy-MM-dd").Contains(date));
        }

        var sortKey = (sort ?? "id").ToLowerInvariant();
        var sortOrder = (order ?? "asc").ToLowerInvariant() == "desc" ? "desc" : "asc";

        query = sortKey switch
        {
            "eksamiaeg" => sortOrder == "asc" ? query.OrderBy(exam => exam.ExamDate) : query.OrderByDescending(exam => exam.ExamDate),
            "koht" => sortOrder == "asc" ? query.OrderBy(exam => exam.Location) : query.OrderByDescending(exam => exam.Location),
            "eksamineerijanimi" => sortOrder == "asc" ? query.OrderBy(exam => exam.ExaminerName) : query.OrderByDescending(exam => exam.ExaminerName),
            "opilanenimi" => sortOrder == "asc" ? query.OrderBy(exam => exam.StudentName) : query.OrderByDescending(exam => exam.StudentName),
            "kestvus" => sortOrder == "asc" ? query.OrderBy(exam => exam.DurationHours) : query.OrderByDescending(exam => exam.DurationHours),
            "email" => sortOrder == "asc" ? query.OrderBy(exam => exam.Email) : query.OrderByDescending(exam => exam.Email),
            _ => sortOrder == "asc" ? query.OrderBy(exam => exam.LegacyId) : query.OrderByDescending(exam => exam.LegacyId)
        };

        var rows = await query.Select(exam => new ExamRowDto
        {
            Id = exam.LegacyId,
            ExamDate = exam.ExamDate == DateTime.MinValue ? string.Empty : exam.ExamDate.ToString("yyyy-MM-dd HH:mm"),
            Location = exam.Location,
            ExaminerName = exam.ExaminerName,
            StudentName = exam.StudentName,
            DurationHours = exam.DurationHours,
            Email = exam.Email
        }).ToListAsync();

        return Ok(new
        {
            data = rows,
            sort = sortKey,
            order = sortOrder,
            filters = new { name = name ?? string.Empty, date = date ?? string.Empty }
        });
    }

    // GET /api/exams/export-json
    [HttpGet("export-json")]
    public async Task<IActionResult> ExportJson()
    {
        var rows = await _db.Exams.AsNoTracking().OrderBy(exam => exam.LegacyId).ToListAsync();
        var payload = rows.Select(exam => new ExamRowDto
        {
            Id = exam.LegacyId,
            ExamDate = exam.ExamDate == DateTime.MinValue ? string.Empty : exam.ExamDate.ToString("yyyy-MM-dd HH:mm"),
            Location = exam.Location,
            ExaminerName = exam.ExaminerName,
            StudentName = exam.StudentName,
            DurationHours = exam.DurationHours,
            Email = exam.Email
        });

        var json = JsonSerializer.Serialize(payload, new JsonSerializerOptions { WriteIndented = true });
        var bytes = Encoding.UTF8.GetBytes(json);
        return File(bytes, "application/json", "eksamid.json");
    }

    // POST /api/exams/import-xml
    [HttpPost("import-xml")]
    public async Task<IActionResult> ImportXml()
    {
        var xmlContent = await ReadXmlContentAsync();
        if (string.IsNullOrWhiteSpace(xmlContent))
        {
            return BadRequest(new { error = "XML sisu ei leitud." });
        }

        XDocument document;
        try
        {
            document = XDocument.Parse(xmlContent);
        }
        catch (Exception)
        {
            return BadRequest(new { error = "Vigane XML formaat." });
        }

        var root = document.Root;
        if (root == null || root.Name != "eksamid")
        {
            return BadRequest(new { error = "XML juurelement peab olema <eksamid>." });
        }

        var exams = root.Elements("eksam").Select(SeedData.ParseExam).ToList();

        _db.Exams.RemoveRange(_db.Exams);
        await _db.SaveChangesAsync();

        _db.Exams.AddRange(exams);
        await _db.SaveChangesAsync();

        // Salvestame XML faili tagasi kettale, et algandmed oleksid sünkroonis.
        var xmlPath = Path.Combine(_environment.ContentRootPath, "XML", "eksamid.xml");
        Directory.CreateDirectory(Path.GetDirectoryName(xmlPath) ?? _environment.ContentRootPath);
        await System.IO.File.WriteAllTextAsync(xmlPath, document.ToString());

        return Ok(new { message = "XML import õnnestus!" });
    }

    private async Task<string?> ReadXmlContentAsync()
    {
        if (Request.Form.Files.Count > 0)
        {
            var file = Request.Form.Files[0];
            using var reader = new StreamReader(file.OpenReadStream(), Encoding.UTF8);
            return await reader.ReadToEndAsync();
        }

        using var bodyReader = new StreamReader(Request.Body, Encoding.UTF8);
        return await bodyReader.ReadToEndAsync();
    }
}
