import { access, readFile } from "node:fs/promises";
import path from "node:path";

const root = process.cwd();
const requiredFiles = [
  "dist/index.html",
  "dist/home.php",
  "dist/project.php",
  "dist/admin.php",
  "dist/404.php",
  "dist/sitemap.php",
  "dist/robots.txt",
  "dist/.htaccess",
  "dist/fon-portfolio.webp",
  "dist/portfolio-social.webp",
];

for (const file of requiredFiles) {
  await access(path.join(root, file));
}

const [indexHtml, htaccess, robots, projectPhp, adminPhp, sitemapPhp] = await Promise.all([
  readFile(path.join(root, "dist/index.html"), "utf8"),
  readFile(path.join(root, "dist/.htaccess"), "utf8"),
  readFile(path.join(root, "dist/robots.txt"), "utf8"),
  readFile(path.join(root, "dist/project.php"), "utf8"),
  readFile(path.join(root, "dist/admin.php"), "utf8"),
  readFile(path.join(root, "dist/sitemap.php"), "utf8"),
]);

const checks = [
  [indexHtml.includes('<html lang="ru">'), "lang=ru"],
  [indexHtml.includes('name="description"'), "description"],
  [indexHtml.includes('rel="canonical"'), "canonical"],
  [indexHtml.includes('property="og:image"'), "Open Graph image"],
  [indexHtml.includes('name="twitter:card"'), "Twitter card"],
  [!indexHtml.includes("fon-portfolio.png"), "old PNG is not referenced"],
  [htaccess.includes("project.php?slug=$1"), "project route"],
  [htaccess.includes("404.php"), "real 404 route"],
  [robots.includes("/sitemap.xml"), "sitemap in robots.txt"],
  [projectPhp.includes("seo_render_vite_page"), "server-rendered project content"],
  [adminPhp.includes("X-Robots-Tag: noindex, nofollow"), "admin noindex"],
  [sitemapPhp.includes("seo_published_projects"), "dynamic published-project sitemap"],
];

const failed = checks.filter(([passed]) => !passed);
if (failed.length > 0) {
  for (const [, label] of failed) console.error(`SEO check failed: ${label}`);
  process.exit(1);
}

console.log(`SEO checks passed: ${checks.length}`);
