// All blog posts come from src/posts/*.md. To add a post, add a Markdown file with the same frontmatter.
const files = import.meta.glob('./posts/*.md', { eager: true });

const words = (raw) => (raw || '').replace(/[#*_>`\-\[\]\(\)]/g, ' ').split(/\s+/).filter(Boolean).length;

export const POSTS = Object.entries(files)
  .map(([path, m]) => {
    const slug = path.split('/').pop().replace(/\.md$/, '');
    const f = m.frontmatter;
    // Everything a reader sees: the article, the short version and the questions
    const extra = [...(f.points || []), ...(f.faq || []).flatMap((q) => [q.q, q.a])].join(' ');
    const total = words(m.rawContent?.()) + words(extra);
    return {
      slug,
      ...f,
      wordCount: total,
      minutes: Math.max(2, Math.ceil(total / 200)),
      Content: m.Content,
      headings: m.getHeadings ? m.getHeadings().filter((h) => h.depth === 2) : [],
    };
  })
  .sort((a, b) => (b.featured ? 1 : 0) - (a.featured ? 1 : 0) || b.date.localeCompare(a.date) || a.slug.localeCompare(b.slug));

export const CATEGORIES = ['Rules and news', 'Installer guides', 'Running the business'];
export const catSlug = (c) => c.toLowerCase().replace(/[^a-z]+/g, '-');
export const fmtDate = (d) => new Date(`${d}T12:00:00`).toLocaleDateString('en-GB', { day: 'numeric', month: 'long', year: 'numeric' });
