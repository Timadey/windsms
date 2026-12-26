/** What customers call each SMS route. Keep the same as App\Enums\SmsRoute::label(). */
export const routeNames = { promotional: 'Offers and news', corporate: 'Important updates' };

export const routeHints = {
    promotional: 'Sales, greetings, events and announcements. People who have blocked marketing SMS won’t get it.',
    corporate: 'Login codes, receipts, delivery updates and reminders. Reaches people who have blocked marketing SMS too. Not for adverts.',
};
