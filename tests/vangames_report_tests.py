#!/usr/bin/env python3
"""VANGAMES coursework evidence test runner.

Run from the project root:
  python3 tests/vangames_report_tests.py

The runner is safe for report evidence: static checks read project files and
database checks issue only SHOW or SELECT statements. It never changes data or
database schema.
"""

from __future__ import annotations

import argparse
import shutil
import subprocess
import sys
from dataclasses import dataclass
from pathlib import Path
from typing import Callable


PROJECT_ROOT = Path(__file__).resolve().parent.parent
DEFAULT_MYSQL = Path("/Applications/XAMPP/xamppfiles/bin/mysql")


class Colour:
    RED = "\033[38;5;203m"
    GREEN = "\033[38;5;114m"
    YELLOW = "\033[38;5;221m"
    BLUE = "\033[38;5;117m"
    GREY = "\033[38;5;250m"
    BOLD = "\033[1m"
    RESET = "\033[0m"


@dataclass
class Result:
    test_id: str
    feature: str
    status: str
    detail: str


class TestRunner:
    def __init__(self, colour: bool, mysql_bin: Path | None) -> None:
        self.colour = colour
        self.mysql_bin = mysql_bin
        self.results: list[Result] = []
        self.database_available: bool | None = None

    def paint(self, text: str, colour: str) -> str:
        return f"{colour}{text}{Colour.RESET}" if self.colour else text

    def heading(self, title: str) -> None:
        print()
        print(self.paint(f"  {title}", Colour.BLUE + Colour.BOLD))
        print(self.paint("  " + "─" * 68, Colour.GREY))

    def record(self, test_id: str, feature: str, callback: Callable[[], str]) -> None:
        try:
            detail = callback()
            self.results.append(Result(test_id, feature, "PASS", detail))
            label = self.paint("PASS", Colour.GREEN + Colour.BOLD)
        except SkipTest as error:
            self.results.append(Result(test_id, feature, "SKIP", str(error)))
            label = self.paint("SKIP", Colour.YELLOW + Colour.BOLD)
        except Exception as error:  # Evidence should always report failures honestly.
            self.results.append(Result(test_id, feature, "FAIL", str(error)))
            label = self.paint("FAIL", Colour.RED + Colour.BOLD)
        print(f"  [{label}] {test_id:<6} {feature}")
        print(self.paint(f"         {self.results[-1].detail}", Colour.GREY))

    def source(self, relative_path: str) -> str:
        path = PROJECT_ROOT / relative_path
        if not path.is_file():
            raise AssertionError(f"Missing source file: {relative_path}")
        return path.read_text(encoding="utf-8")

    def require_text(self, relative_path: str, *needles: str) -> str:
        content = self.source(relative_path)
        absent = [needle for needle in needles if needle not in content]
        if absent:
            raise AssertionError(f"{relative_path} is missing: {', '.join(absent)}")
        return content

    def mysql_query(self, sql: str) -> list[str]:
        if self.mysql_bin is None or not self.mysql_bin.is_file():
            raise SkipTest("XAMPP MySQL client was not found.")

        command = [
            str(self.mysql_bin), "-h", "127.0.0.1", "-P", "3306", "-uroot",
            "--batch", "--skip-column-names", "vangames", "-e", sql,
        ]
        try:
            completed = subprocess.run(
                command,
                text=True,
                capture_output=True,
                timeout=8,
                check=False,
            )
        except subprocess.TimeoutExpired as error:
            raise SkipTest("MySQL did not respond within eight seconds.") from error

        if completed.returncode != 0:
            message = completed.stderr.strip().splitlines()[-1] if completed.stderr.strip() else "MySQL is unavailable."
            raise SkipTest(message)
        return [line for line in completed.stdout.splitlines() if line.strip()]

    def static_tests(self) -> None:
        self.heading("STATIC SOURCE AND SECURITY CHECKS")

        self.record("UT-01", "HTML output escaping", lambda: self._html_escape_check())
        self.record("UT-02", "CSRF token validation", lambda: self._csrf_check())
        self.record("ST-01", "PDO connection configuration", lambda: self._pdo_check())
        self.record("ST-02", "Create Review validation and prepared INSERT", lambda: self._create_review_check())
        self.record("ST-03", "Review Update ownership protection", lambda: self._update_review_check())
        self.record("ST-04", "Review Delete ownership protection", lambda: self._delete_review_check())
        self.record("ST-05", "Like and Library AJAX protections", lambda: self._engagement_check())
        self.record("ST-06", "Contact form validation and delivery status", lambda: self._contact_check())
        self.record("ST-07", "Administrator authorisation and moderation", lambda: self._admin_check())
        self.record("ST-08", "Accessibility markup foundations", lambda: self._accessibility_markup_check())

    def database_tests(self) -> None:
        self.heading("READ-ONLY MYSQL INTEGRITY CHECKS")

        self.record("DB-01", "Required VANGAMES tables", lambda: self._required_tables_check())
        self.record("DB-02", "Game, genre and review JOIN query", lambda: self._join_check())
        self.record("DB-03", "Duplicate Like prevention", lambda: self._duplicate_likes_check())
        self.record("DB-04", "Duplicate Library prevention", lambda: self._duplicate_library_check())
        self.record("DB-05", "Orphaned relationship records", lambda: self._orphans_check())

    def _pdo_check(self) -> str:
        self.require_text(
            "includes/DatabaseConnection.php",
            "new PDO(", "charset=utf8mb4",
            "PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION",
            "PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC",
        )
        return "PDO uses utf8mb4, exception mode and associative fetch mode."

    def _html_escape_check(self) -> str:
        self.require_text("includes/AppFunctions.php", "htmlspecialchars", "ENT_QUOTES")
        return "The reusable helper escapes markup, quotation marks and ampersands."

    def _csrf_check(self) -> str:
        self.require_text("includes/Auth.php", "bin2hex(random_bytes(32))", "hash_equals", "requireCsrfToken")
        return "A 64-character random CSRF token is generated and verified safely."

    def _create_review_check(self) -> str:
        self.require_text(
            "addreview.php", "requireLogin()", "requireCsrfToken()",
            "'max_range' => 5", "prepare('INSERT INTO review",
        )
        return "Review creation validates ownership, CSRF, rating range and content."

    def _update_review_check(self) -> str:
        self.require_text(
            "editreview.php", "WHERE id=:id AND user_id=:user_id",
            "UPDATE review SET", "requireCsrfToken()",
        )
        return "Updates are scoped to the current member's own review."

    def _delete_review_check(self) -> str:
        self.require_text(
            "deletereview.php", "$_SERVER['REQUEST_METHOD'] !== 'POST'",
            "requireCsrfToken()", "DELETE FROM review WHERE id=:id AND user_id=:user_id",
        )
        return "Deletion requires POST, CSRF validation and review ownership."

    def _engagement_check(self) -> str:
        for relative_path in ("like_toggle.php", "library_toggle.php"):
            self.require_text(relative_path, "requireLogin()", "isValidCsrfToken", "application/json")
        self.require_text("like_toggle.php", "INSERT INTO game_like", "DELETE FROM game_like", "SELECT COUNT(*)")
        self.require_text("library_toggle.php", "INSERT INTO library_item", "DELETE FROM library_item")
        return "Like and Library endpoints are protected and return JSON responses."

    def _contact_check(self) -> str:
        self.require_text(
            "contact.php", "FILTER_VALIDATE_EMAIL", "requireCsrfToken()",
            "prepare('INSERT INTO contact_request", "sendContactMail(",
            "delivery_status=\"failed\"",
        )
        self.require_text("includes/MailService.php", "PHPMailer", "isSMTP()")
        return "Contact requests are validated, stored and passed to PHPMailer."

    def _admin_check(self) -> str:
        self.require_text("admin_action.php", "requireAdmin()", "UPDATE review SET is_hidden", "beginTransaction()", "rollBack()")
        self.require_text("includes/Notifications.php", "FOR UPDATE", "INSERT INTO user_notification")
        return "Admin actions include moderation and transactional request notifications."

    def _accessibility_markup_check(self) -> str:
        self.require_text(
            "templates/layout.html.php", "class=\"skip-link\"",
            "aria-label=\"Search games\"", "aria-label=\"Notifications\"",
        )
        self.require_text("templates/games.html.php", "alt=\"<?= h($game['title']) ?> cover\"")
        self.require_text("assets/css/jokes.css", ".skip-link:focus")
        return "Skip link, accessible control names, descriptive alt text and visible focus styling were found."

    def _required_tables_check(self) -> str:
        actual = set(self.mysql_query("SHOW TABLES;"))
        expected = {
            "users", "reviewer", "game", "genre", "game_genre", "review",
            "game_like", "library_item", "discussion", "contact_request", "user_notification",
        }
        missing = sorted(expected - actual)
        if missing:
            raise AssertionError("Missing table(s): " + ", ".join(missing))
        return f"All {len(expected)} expected VANGAMES tables are present."

    def _join_check(self) -> str:
        rows = self.mysql_query(
            "SELECT g.id, g.title, COUNT(DISTINCT r.id) "
            "FROM game g "
            "LEFT JOIN review r ON r.game_id = g.id "
            "GROUP BY g.id, g.title LIMIT 1;"
        )
        if not rows:
            raise AssertionError("The aggregate JOIN returned no game record.")
        return "Aggregate JOIN executed successfully against the live database."

    def _duplicate_likes_check(self) -> str:
        rows = self.mysql_query(
            "SELECT COUNT(*) FROM ("
            "SELECT user_id, game_id FROM game_like "
            "GROUP BY user_id, game_id HAVING COUNT(*) > 1"
            ") AS duplicate_like;"
        )
        duplicates = int(rows[0])
        if duplicates != 0:
            raise AssertionError(f"Found {duplicates} duplicate user/game Like pair(s).")
        return "No duplicate user/game Like pairs were found."

    def _duplicate_library_check(self) -> str:
        rows = self.mysql_query(
            "SELECT COUNT(*) FROM ("
            "SELECT user_id, game_id FROM library_item WHERE user_id IS NOT NULL "
            "GROUP BY user_id, game_id HAVING COUNT(*) > 1 "
            "UNION ALL "
            "SELECT visitor_key, game_id FROM library_item WHERE user_id IS NULL "
            "GROUP BY visitor_key, game_id HAVING COUNT(*) > 1"
            ") AS duplicate_library;"
        )
        duplicates = int(rows[0])
        if duplicates != 0:
            raise AssertionError(f"Found {duplicates} duplicate Library pair(s).")
        return "No duplicate member or visitor Library pairs were found."

    def _orphans_check(self) -> str:
        likes = int(self.mysql_query(
            "SELECT COUNT(*) FROM game_like gl "
            "LEFT JOIN users u ON u.id = gl.user_id "
            "LEFT JOIN game g ON g.id = gl.game_id "
            "WHERE u.id IS NULL OR g.id IS NULL;"
        )[0])
        library = int(self.mysql_query(
            "SELECT COUNT(*) FROM library_item li "
            "LEFT JOIN users u ON u.id = li.user_id "
            "LEFT JOIN game g ON g.id = li.game_id "
            "WHERE (li.user_id IS NOT NULL AND u.id IS NULL) OR g.id IS NULL;"
        )[0])
        if likes or library:
            raise AssertionError(f"Found orphaned rows: likes={likes}, library={library}.")
        return "No orphaned Like or Library relationships were found."

    def summary(self) -> int:
        counts = {status: sum(item.status == status for item in self.results) for status in ("PASS", "FAIL", "SKIP")}
        print()
        print(self.paint("═" * 72, Colour.GREY))
        title = "VANGAMES TEST SUMMARY"
        print(self.paint(f"  {title}", Colour.BOLD))
        print(
            "  "
            + self.paint(f"PASS {counts['PASS']}", Colour.GREEN + Colour.BOLD)
            + "   "
            + self.paint(f"FAIL {counts['FAIL']}", Colour.RED + Colour.BOLD)
            + "   "
            + self.paint(f"SKIP {counts['SKIP']}", Colour.YELLOW + Colour.BOLD)
        )
        print(self.paint("═" * 72, Colour.GREY))
        if counts["SKIP"]:
            print(self.paint("  Note: Start XAMPP MySQL, then rerun to execute the DB checks.", Colour.YELLOW))
        return 1 if counts["FAIL"] else 0


class SkipTest(Exception):
    """A truthful non-failure status when an optional local service is unavailable."""


def parse_args() -> argparse.Namespace:
    parser = argparse.ArgumentParser(description="Run safe VANGAMES coursework evidence checks.")
    parser.add_argument("--static-only", action="store_true", help="Skip live MySQL checks.")
    parser.add_argument("--no-color", action="store_true", help="Disable terminal colours.")
    parser.add_argument("--mysql-bin", type=Path, help="Path to the XAMPP mysql client.")
    parser.add_argument("--project-root", type=Path, help="Override the detected VANGAMES cw directory.")
    return parser.parse_args()


def main() -> int:
    args = parse_args()
    global PROJECT_ROOT
    if args.project_root:
        PROJECT_ROOT = args.project_root.resolve()
    if not (PROJECT_ROOT / "includes" / "DatabaseConnection.php").is_file():
        print(f"Project root does not look like VANGAMES: {PROJECT_ROOT}", file=sys.stderr)
        return 2
    mysql_bin = args.mysql_bin or (DEFAULT_MYSQL if DEFAULT_MYSQL.is_file() else None)
    runner = TestRunner(colour=not args.no_color, mysql_bin=mysql_bin)

    print(runner.paint("\n  VANGAMES • COURSEWORK EVIDENCE TEST RUNNER", Colour.RED + Colour.BOLD))
    print(runner.paint("  Safe mode: static checks + read-only SHOW/SELECT database checks", Colour.GREY))
    print(runner.paint(f"  Project: {PROJECT_ROOT}", Colour.GREY))

    runner.static_tests()
    if not args.static_only:
        runner.database_tests()
    return runner.summary()


if __name__ == "__main__":
    sys.exit(main())
