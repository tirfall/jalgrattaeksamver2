using Microsoft.AspNetCore.Mvc;

namespace ExamApp.Controllers;

// MVC pages (table + admin profile).
public class ExamsController : Controller
{
    public IActionResult Index()
    {
        ViewBag.IsAdmin = HttpContext.Session.GetString("IsAdmin") == "true";
        return View();
    }

    public IActionResult Profile()
    {
        if (HttpContext.Session.GetString("IsAdmin") != "true")
        {
            return RedirectToAction(nameof(Index));
        }

        return View();
    }

    [HttpPost]
    public IActionResult EnableAdmin()
    {
        HttpContext.Session.SetString("IsAdmin", "true");
        return Ok(new { message = "Admin enabled." });
    }

    [HttpPost]
    public IActionResult DisableAdmin()
    {
        HttpContext.Session.Remove("IsAdmin");
        return Ok(new { message = "Admin disabled." });
    }
}
