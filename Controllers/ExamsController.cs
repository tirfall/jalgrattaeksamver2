using Microsoft.AspNetCore.Mvc;

namespace ExamApp.Controllers;

// MVC pages (table + import screen).
public class ExamsController : Controller
{
    public IActionResult Index()
    {
        return View();
    }

    public IActionResult Import()
    {
        return View();
    }
}
