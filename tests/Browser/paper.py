"""Exercise the real Inertia forms on an isolated CI database."""
import os
import secrets
import subprocess
import time
from urllib.request import urlopen

from playwright.sync_api import expect, sync_playwright


def run():
    base = "http://127.0.0.1:8080"
    if (
        os.environ.get("APP_ENV") != "testing"
        or os.environ.get("DB_DATABASE") != "mizan_ci"
        or os.environ.get("DB_CONNECTION") != "pgsql"
        or os.environ.get("DB_HOST") != "127.0.0.1"
        or os.environ.get("APP_URL") != base
        or os.environ.get("DB_URL")
    ):
        raise RuntimeError("This test requires the isolated CI environment")

    password = secrets.token_urlsafe(32)
    fixture = r"""
        $user = App\Models\User::factory()->create([
            'email' => config('research.operator_email'),
            'password' => Illuminate\Support\Facades\Hash::make(getenv('PAPER_FIXTURE_PASSWORD')),
        ]);
        $workspace = App\Models\Workspace::create(['name' => 'CI', 'owner_user_id' => $user->id]);
        $workspace->members()->attach($user->id, ['role' => 'owner']);
    """
    subprocess.run(
        ["php", "artisan", "tinker", "--execute=" + fixture],
        env={**os.environ, "PAPER_FIXTURE_PASSWORD": password},
        check=True,
    )
    server = subprocess.Popen(["php", "artisan", "serve", "--host=127.0.0.1", "--port=8080", "--no-reload"])
    try:
        for _ in range(50):
            try:
                with urlopen(base + "/up", timeout=1):
                    break
            except OSError:
                time.sleep(0.2)
        else:
            raise RuntimeError("Local test server unavailable")

        with sync_playwright() as driver:
            browser = driver.chromium.launch()
            page = browser.new_page(viewport={"width": 390, "height": 844})
            page.goto(base + "/login")
            page.locator("#email").fill(os.environ["RESEARCH_OPERATOR_EMAIL"])
            page.locator("#password").fill(password)
            page.locator('[data-test="login-button"]').click()
            page.wait_for_url(base + "/dashboard")
            page.goto(base + "/trading")
            settings = {
                "Starting capital": 1000, "Cash buffer": 100, "Portfolio exposure": 700,
                "Exposure per stock": 300, "Correlated exposure": 500, "Maximum positions": 3,
                "Loss per trade": 25, "Daily loss": 30, "Weekly loss": 40, "Maximum drawdown": 50,
                "Consecutive losses": 1, "Cooldown (minutes)": 60, "Minimum reward": 1,
                "Maximum spread": 100, "Slippage": 0, "Fee per side": 10,
                "Minimum liquidity": 1, "Maximum quote age": 60,
            }
            for label, value in settings.items():
                page.get_by_label(label).fill(str(value))
            page.get_by_role("button", name="Create paper account").click()
            expect(page.get_by_text("Paper account created.")).to_be_visible()
            expect(page.get_by_text("No eligible stocks", exact=False)).to_be_visible()
            page.get_by_role("button", name="Stop entries").click()
            expect(page.get_by_text("Emergency stop latched.", exact=False).first).to_be_visible()
            page.reload()
            expect(page.get_by_text("New entries are halted.", exact=False)).to_be_visible()
            expect(page.get_by_role("button", name="Simulate buy")).to_have_count(0)
            browser.close()
    finally:
        server.terminate()
        server.wait(timeout=10)


if __name__ == "__main__":
    run()
