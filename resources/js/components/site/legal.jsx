import SiteLayout from '@/layouts/site-layout';

const slug = (title) => title.toLowerCase().replace(/[^a-z]+/g, '-');

/** Terms and Privacy: numbered sections, with a list of them to jump from. */
export default function Legal({ title, description, updated, intro, sections }) {
    return (
        <SiteLayout title={title} description={description} lead={`Last updated ${updated}`}>
            <div className="grid gap-7 md:grid-cols-[220px_1fr] md:gap-14">
                <nav aria-label="On this page" className="hidden md:block">
                    <ol className="sticky top-8 flex flex-col text-sm text-muted-foreground">
                        {sections.map(([name], i) => (
                            <li key={name}>
                                <a href={`#${slug(name)}`} className="flex min-h-9 items-center hover:text-primary">
                                    {i + 1}. {name}
                                </a>
                            </li>
                        ))}
                    </ol>
                </nav>
                <article className="flex max-w-2xl flex-col gap-7 text-[15px] leading-relaxed text-muted-foreground md:text-base [&_a]:font-semibold [&_a]:text-primary [&_a]:underline [&_li]:pl-1 [&_strong]:text-foreground [&_ul]:mt-2 [&_ul]:list-disc [&_ul]:space-y-1.5 [&_ul]:pl-5">
                    <p>{intro}</p>
                    {sections.map(([name, content], i) => (
                        <section key={name} id={slug(name)} className="scroll-mt-6">
                            <h2 className="mb-1.5 text-xl font-extrabold text-foreground md:text-2xl">
                                {i + 1}. {name}
                            </h2>
                            <div className="flex flex-col gap-2.5">{content}</div>
                        </section>
                    ))}
                </article>
            </div>
        </SiteLayout>
    );
}
