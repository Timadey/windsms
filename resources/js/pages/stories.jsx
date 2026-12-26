import { StartPanel } from '@/components/site/start';
import SiteLayout from '@/layouts/site-layout';
import { Church, Users, Vote } from 'lucide-react';

const highlights = [
    ['12M+', 'Messages delivered'],
    ['1,800+', 'Organizations served'],
    ['98.4%', 'Campaign success rate'],
    ['10,000+', 'Monthly active senders'],
];

const stories = [
    {
        icon: Church,
        title: 'A church increased attendance',
        result: '35% attendance growth',
        text: 'Weekly reminders and personalized follow-up messages helped members stay connected and boosted attendance by 35% in under 3 months.',
    },
    {
        icon: Vote,
        title: 'A student aspirant won her election',
        result: 'Highest win margin in 5 years',
        text: 'She used segmented SMS broadcasts to mobilize supporters across faculties, resulting in record-breaking turnout on election day.',
    },
    {
        icon: Users,
        title: 'A business tripled returning customers',
        result: '3× retention boost',
        text: 'Automated promotional and loyalty campaigns helped this business see triple the customer return rate within 8 weeks.',
    },
];

const quotes = [
    ['Pastor Daniel', 'Lead Pastor, Grace Chapel', 'WindSMS transformed the way we communicate with our members. Attendance and engagement skyrocketed.'],
    ['Blessing O.', 'Student Leader & Elected Treasurer', 'My campaign relied entirely on WindSMS. It gave me the confidence and reach I needed to win.'],
    ['Samuel Ade', 'Retail Store Owner', 'The retention automation helped my business grow faster than any other tool I’ve tried. Worth every naira.'],
];

export default function Stories() {
    return (
        <SiteLayout title="Success stories" lead="How teams, leaders and businesses use windsms." pose="sent">
            <dl className="grid grid-cols-2 gap-x-4 gap-y-5 md:grid-cols-4">
                {highlights.map(([value, label]) => (
                    <div key={label} className="flex flex-col-reverse">
                        <dt className="text-[13px] text-muted-foreground">{label}</dt>
                        <dd className="font-display text-[28px] leading-tight font-extrabold text-primary tabular-nums md:text-4xl">{value}</dd>
                    </div>
                ))}
            </dl>
            <ul className="grid gap-7 md:grid-cols-3 md:gap-10">
                {stories.map(({ icon: Icon, title, result, text }) => (
                    <li key={title} className="flex flex-col gap-1.5">
                        <span className="mb-1 flex size-11 items-center justify-center rounded-xl bg-muted text-primary">
                            <Icon className="size-[22px]" />
                        </span>
                        <h2 className="text-xl font-extrabold">{title}</h2>
                        <p className="text-sm font-bold text-primary">{result}</p>
                        <p className="text-sm text-muted-foreground">{text}</p>
                    </li>
                ))}
            </ul>
            <section>
                <h2 className="text-[26px] font-extrabold md:text-4xl">What people say</h2>
                <div className="mt-3 grid gap-3 md:mt-6 md:grid-cols-3 md:gap-5">
                    {quotes.map(([name, role, quote]) => (
                        <figure key={name} className="flex flex-col gap-3 rounded-2xl border bg-card p-4 md:p-6">
                            <blockquote className="flex-1 text-[15px]">“{quote}”</blockquote>
                            <figcaption className="text-[13px] text-muted-foreground">
                                <strong className="block text-sm text-foreground">{name}</strong>
                                {role}
                            </figcaption>
                        </figure>
                    ))}
                </div>
            </section>
            <StartPanel />
        </SiteLayout>
    );
}
