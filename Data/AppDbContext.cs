using ExamApp.Models;
using Microsoft.EntityFrameworkCore;

namespace ExamApp.Data;

// DB context for the exams table.
public class AppDbContext : DbContext
{
    public AppDbContext(DbContextOptions<AppDbContext> options) : base(options)
    {
    }

    public DbSet<Exam> Exams => Set<Exam>();
}
