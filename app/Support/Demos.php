<?php

namespace App\Support;

/**
 * "Try it" demos on the feature pages: one real-life moment, told two ways
 * (the old way, and with BookSuite), step by step.
 * Each: scenario, who [initials, title, detail], old [[time, text, tag]], new [[time, text, tag]],
 * result [label, old value, new value], optional bar [label, from, to, start hour, end hour, note].
 */
class Demos
{
    public const OLD_LABEL = 'The old way';

    public const ALL = [
        'online-bookings' => [
            'scenario' => 'A guest wants a table at 11pm',
            'who' => ['SJ', 'Sam, party of 2', 'Saturday 19:30 · booking from the sofa'],
            'old' => [['Fri 23:04', 'Sam finds your number, but you’re closed. They’ll try tomorrow.', 'Missed'], ['Sat 11:40', 'Sam calls during prep. Nobody hears the phone.', 'Missed'], ['Sat 12:15', 'Sam books somewhere else that takes bookings online.', 'Lost']],
            'new' => [['Fri 23:04', 'Sam taps Book on your Instagram and sees only times you can really seat.', 'Browsing'], ['Fri 23:05', 'Sam picks 19:30 and gets a confirmation email straight away.', 'Confirmed'], ['Sat 19:28', 'Sam’s booking is already in the diary on a table for two.', 'Arrived']],
            'result' => ['Bookings taken while you’re closed', 'None', 'All of them'],
        ],
        'diary' => [
            'scenario' => 'A phone booking at the busiest moment',
            'who' => ['PH', 'Phone call, party of 4', 'Tonight 20:00 · host is seating a table'],
            'old' => [['18:52', 'The host flicks through the book, then the pencilled-in walk-ins.', 'Searching'], ['18:54', 'Table 7 looks free, but a booking was written on the wrong page.', 'Unsure'], ['20:00', 'Two parties arrive for table 7.', 'Double-booked']],
            'new' => [['18:52', 'The host types a name and party size; BookSuite suggests table 7 at 20:00.', 'Suggested'], ['18:53', 'The booking appears on the timeline on every screen.', 'Confirmed'], ['20:00', 'Table 7 is ready and free until 22:00.', 'Seated']],
            'result' => ['Time to take a phone booking', 'About 3 minutes', 'Under 30 seconds'],
            'bar' => ['Table 7 tonight', '20:00', '22:00', 18, 23, 'Held for the party of 4'],
        ],
        'floor-plan' => [
            'scenario' => 'A party of 8 arrives',
            'who' => ['GR', 'Group of 8', 'Friday 19:30 · needs two tables'],
            'old' => [['Thu 12:00', 'The booking for 8 goes on a list of names, with no tables set aside.', 'Written down'], ['Fri 19:30', 'The host hunts for two free tables next to each other.', 'Waiting'], ['Fri 19:45', 'Another party is moved so the group can sit together.', 'Shuffled']],
            'new' => [['Thu 12:00', 'The booking for 8 is placed on tables 5–6, a joined pair on the plan.', 'Confirmed'], ['Fri 19:30', 'The host sees both tables ready and free until 22:00.', 'Ready'], ['Fri 19:32', 'The group is seated together.', 'Seated']],
            'result' => ['Wait at the door', '15 minutes', 'Straight to the table'],
            'bar' => ['Tables 5–6 on Friday', '19:30', '22:00', 18, 23, 'Joined for the group of 8'],
        ],
        'reminders' => [
            'scenario' => 'A guest forgets their booking',
            'who' => ['AL', 'Alex, party of 4', 'Thursday 20:00'],
            'old' => [['Thu 15:00', 'Nobody has time to ring round today’s bookings.', 'No reminder'], ['Thu 20:00', 'Table for four sits empty.', 'Waiting'], ['Thu 20:30', 'Alex has forgotten. The table earns nothing all night.', 'No-show']],
            'new' => [['Thu 15:00', 'A reminder text goes out automatically.', 'Sent'], ['Thu 15:04', 'Alex replies C to cancel. The diary updates itself.', 'Cancelled'], ['Thu 15:05', 'The table goes to the next guest on the waitlist.', 'Rebooked']],
            'result' => ['Empty table at 8pm', 'Yes', 'No'],
        ],
        'deposits' => [
            'scenario' => 'A group of 10 books for Saturday',
            'who' => ['BD', 'Birthday, party of 10', 'Saturday 19:00 · deposit £10 a head'],
            'old' => [['Mon', 'The booking is taken on trust, with no deposit.', 'Booked'], ['Sat 17:00', 'The organiser rings: only four can make it now.', 'Changed'], ['Sat 19:00', 'Six seats sit empty on your busiest night.', 'Lost']],
            'new' => [['Mon', 'The organiser pays a £100 deposit and agrees to your policy.', 'Paid'], ['Sat 17:00', 'Late changes keep the deposit, as your policy says.', 'Protected'], ['Sat 19:00', 'The deposit comes off the final bill.', 'Settled']],
            'result' => ['Lost on a late drop-out', 'Up to £300', '£0'],
        ],
        'waitlist' => [
            'scenario' => 'Fully booked, then a cancellation',
            'who' => ['WL', 'Jo, party of 2', 'Friday 20:00 · fully booked'],
            'old' => [['Thu', 'Jo sees “no availability” and books elsewhere.', 'Lost'], ['Fri 17:10', 'A table for two cancels.', 'Cancelled'], ['Fri 20:00', 'The table sits empty unless a walk-in turns up.', 'Empty']],
            'new' => [['Thu', 'Jo joins the waitlist for 20:00.', 'Waiting'], ['Fri 17:10', 'A table for two cancels and Jo is offered it by text.', 'Offered'], ['Fri 17:12', 'Jo books it. The table is full again.', 'Booked']],
            'result' => ['Cancellation refilled', 'Rarely', 'In minutes'],
        ],
        'guest-profiles' => [
            'scenario' => 'A regular books again',
            'who' => ['MR', 'Maria, party of 2', '12th visit · nut allergy'],
            'old' => [['Booking', 'Maria books online. She’s just another name on the list.', 'Booked'], ['Arrival', 'A new waiter doesn’t know she’s a regular.', 'Unknown'], ['Ordering', 'Maria has to explain her nut allergy again.', 'Repeated']],
            'new' => [['Booking', 'Maria’s profile shows 12 visits and a nut allergy.', 'Recognised'], ['Arrival', 'The host welcomes her back by name.', 'Welcomed'], ['Ordering', 'The allergy is already on the day sheet for the kitchen.', 'Safe']],
            'result' => ['Guest feels remembered', 'Sometimes', 'Every time'],
        ],
        'events' => [
            'scenario' => 'Filling a quiet Tuesday',
            'who' => ['WN', 'Wine dinner', 'Tuesday · 30 places · £45 a ticket'],
            'old' => [['3 weeks out', 'Names go in a notebook; nobody pays until the night.', 'Pencilled'], ['The day', 'Six people don’t turn up.', 'No-shows'], ['After', 'Takings are hard to count against the guest list.', 'Muddled']],
            'new' => [['3 weeks out', 'A poster and event link go out; guests book and pay.', 'Selling'], ['1 week out', 'All 30 places sold, with £1,350 already in.', 'Sold out'], ['The night', 'Print the guest list and pour the first glass.', 'Ready']],
            'result' => ['Paid before the night', '£0', '£1,350'],
        ],
        'gift-vouchers' => [
            'scenario' => 'A last-minute Christmas present',
            'who' => ['GV', 'Gift voucher, £50', 'Bought 23 December · sent on Christmas Day'],
            'old' => [['23 Dec', 'The buyer has to come in to buy a paper voucher.', 'In person'], ['24 Dec', 'They’re away for Christmas and can’t get to you.', 'Lost sale'], ['January', 'They buy a gift card from a chain instead.', 'Gone']],
            'new' => [['23 Dec', 'The buyer pays £50 online from your voucher page.', 'Paid'], ['25 Dec', 'The voucher arrives by email on Christmas morning.', 'Sent'], ['February', 'It’s redeemed at the till, with £8 left for next time.', 'Redeemed']],
            'result' => ['Money in before the meal', '£0', '£50'],
        ],
        'self-serve-ordering' => [
            'scenario' => 'The lunchtime queue',
            'who' => ['KS', 'Kiosk, take away', '12:30 · six people waiting'],
            'old' => [['12:30', 'Six people queue to order at one till.', 'Queueing'], ['12:38', 'Two give up and walk out.', 'Lost'], ['12:40', 'The kitchen gets orders on scribbled tickets.', 'Busy']],
            'new' => [['12:30', 'Guests order and pay at the kiosk or by QR code.', 'Ordering'], ['12:31', 'Each order lands on the kitchen board with a number.', 'Preparing'], ['12:39', 'The number flashes up on the screen: ready to collect.', 'Ready']],
            'result' => ['Time in the queue', '8 minutes', 'None'],
        ],
        'menu-screens' => [
            'scenario' => 'Lunch rush, and the soup sells out',
            'who' => ['MS', 'Three screens above the counter', 'Deli · 12:20'],
            'old' => [['12:20', 'The soup sells out but the printed board still shows it.', 'Out of date'], ['12:25', 'Customers queue, then ask for soup.', 'Disappointed'], ['Tomorrow', 'Someone reprints the menu board for a price change.', 'Reprinting']],
            'new' => [['12:20', 'Staff tap “sold out” on the soup.', 'Sold out'], ['12:20', 'All three screens mark it within 30 seconds.', 'Updated'], ['12:21', 'A featured panel shows the sandwich deal instead.', 'Promoted']],
            'result' => ['Time to update every screen', 'A reprint', '30 seconds'],
        ],
        'till' => [
            'scenario' => 'A table orders mains while starters are out',
            'who' => ['T4', 'Table 4, party of 4', 'Starters served · mains on hold'],
            'old' => [['19:40', 'Mains are written on a pad and walked to the kitchen.', 'Written'], ['19:45', 'The kitchen starts mains too early.', 'Too soon'], ['20:20', 'The bill is added up by hand and a discount isn’t recorded.', 'Unclear']],
            'new' => [['19:40', 'Mains go on the bill and are held.', 'Held'], ['19:55', 'One tap fires mains when starters are cleared.', 'Fired'], ['20:20', 'The bill is ready, with every discount recorded by name.', 'Settled']],
            'result' => ['Every change recorded', 'No', 'Yes, by name'],
        ],
        'inventory' => [
            'scenario' => 'Running out of a favourite lager',
            'who' => ['ST', 'Peroni, 30L keg', 'Friday night'],
            'old' => [['Thu', 'Nobody counts the cellar before the weekend.', 'Unknown'], ['Fri 21:00', 'The keg runs dry mid-service.', 'Run out'], ['Fri 21:05', 'Guests are told “sorry, none left”.', 'Lost sales']],
            'new' => [['Thu', 'Each pint sold counts the keg down; it shows as low.', 'Low stock'], ['Thu 10:00', 'It’s on the suggested order and arrives Friday morning.', 'Ordered'], ['Fri 21:00', 'The spare keg is on.', 'Pouring']],
            'result' => ['Ran out on a Friday', 'Yes', 'No'],
        ],
        'menus' => [
            'scenario' => 'A dish sells out mid-service',
            'who' => ['MN', 'Hake special', '20:15 · last portion gone'],
            'old' => [['20:15', 'The kitchen shouts that the hake has gone.', 'Sold out'], ['20:20', 'Two more tables order it from the printed menu.', 'Ordered'], ['20:25', 'Staff go back to explain and take new orders.', 'Awkward']],
            'new' => [['20:15', 'The hake is marked as sold out in one tap.', 'Sold out'], ['20:15', 'It disappears from QR, kiosk and online ordering.', 'Hidden'], ['20:20', 'Nobody orders a dish you can’t make.', 'Sorted']],
            'result' => ['Orders for a sold-out dish', 'A few every night', 'None'],
        ],
        'design-studio' => [
            'scenario' => 'Launching a new look',
            'who' => ['DS', 'New logo and colours', 'Emails, booking page, vouchers'],
            'old' => [['Week 1', 'Ask a designer for new email and voucher templates.', 'Waiting'], ['Week 3', 'The booking page still has the old colours.', 'Mismatched'], ['Week 4', 'A bill for design work arrives.', 'Costly']],
            'new' => [['Minute 1', 'Upload the logo and pick colours in the brand kit.', 'Brand kit'], ['Minute 5', 'Emails, booking page and vouchers all update.', 'Matching'], ['Minute 10', 'Print new posters and table QR cards.', 'Printed']],
            'result' => ['Time to rebrand everything', 'Weeks', 'Minutes'],
        ],
        'reports' => [
            'scenario' => 'Planning next month’s rota',
            'who' => ['RP', 'Manager', 'Monday morning'],
            'old' => [['09:00', 'Count covers from the booking book by hand.', 'Counting'], ['10:30', 'Guess which nights were busy.', 'Guessing'], ['Later', 'Too many staff on Tuesday, too few on Thursday.', 'Off']],
            'new' => [['09:00', 'Open reports: covers, no-shows and busy times by day.', 'Ready'], ['09:05', 'Thursdays are up 18% on last month.', 'Spotted'], ['09:10', 'Add a server on Thursdays.', 'Planned']],
            'result' => ['Time to see the month', '90 minutes', '5 minutes'],
        ],
        'reviews-marketing' => [
            'scenario' => 'A great night, the morning after',
            'who' => ['TY', 'Tom, party of 2', 'Ate with you last night'],
            'old' => [['Next day', 'Tom means to leave a review, then forgets.', 'Forgotten'], ['Next month', 'He doesn’t hear from you again.', 'Quiet'], ['Later', 'He tries somewhere new.', 'Lost']],
            'new' => [['09:00', 'A thank-you email arrives with your review link.', 'Sent'], ['09:03', 'Tom leaves five stars on Google.', 'Reviewed'], ['09:04', 'He taps Book again for next month.', 'Rebooked']],
            'result' => ['Review and return visit', 'Left to chance', 'Asked for, every time'],
        ],
        'availability-rules' => [
            'scenario' => 'Everyone wants 19:30',
            'who' => ['PC', 'Saturday', '40 covers want to arrive at once'],
            'old' => [['Booking', 'Every table is taken for 19:30.', 'Overloaded'], ['19:30', '40 guests arrive in ten minutes.', 'Swamped'], ['20:15', 'The kitchen is 25 minutes behind.', 'Slow']],
            'new' => [['Booking', 'Pacing allows 16 covers per 15 minutes.', 'Paced'], ['Booking', 'Guests are offered 19:15 and 19:45 instead.', 'Spread'], ['20:15', 'Tickets come in steadily; food goes out on time.', 'Smooth']],
            'result' => ['Covers arriving at 19:30', '40', '16'],
        ],
        'staff-logins' => [
            'scenario' => 'A void at the end of the night',
            'who' => ['ST', 'Bar team', 'Friday close'],
            'old' => [['22:30', 'Everyone uses the same till login.', 'Shared'], ['22:45', 'A £60 void appears on the till.', 'Voided'], ['Next day', 'Nobody knows who did it or why.', 'Unknown']],
            'new' => [['22:30', 'Each person uses their own PIN.', 'Signed in'], ['22:45', 'The void needs a manager’s approval.', 'Approved'], ['Next day', 'The audit log shows who did it and when.', 'Recorded']],
            'result' => ['Who made the change', 'Unknown', 'Named'],
        ],
        'privacy-gdpr' => [
            'scenario' => 'A guest asks for their data',
            'who' => ['DR', 'Data request', 'A guest emails asking what you hold'],
            'old' => [['Day 1', 'Search the booking book, emails and spreadsheets.', 'Searching'], ['Day 10', 'Copy it all into a document by hand.', 'Collating'], ['Day 25', 'Hope nothing was missed.', 'Unsure']],
            'new' => [['Minute 1', 'Open the guest’s profile.', 'Found'], ['Minute 2', 'Download everything you hold in one file.', 'Exported'], ['Minute 3', 'Send it, or delete it if they ask.', 'Done']],
            'result' => ['Time to answer', 'Days', 'Minutes'],
        ],
    ];

    public static function for(string $slug): ?array
    {
        return self::ALL[$slug] ?? null;
    }
}
