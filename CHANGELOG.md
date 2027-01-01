# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- A changelog recording notable changes for each release.
- An MJML component that turns an email into a complete document with its language and reading direction.
- A Head component for everything that applies to the whole email rather than to one place in it.
- A Body component that sets the width of an email and the color behind it.
- A Section component for the rows of an email, with background images that show in classic Outlook too.
- A Column component that places content side by side and stacks it on phones, with gutters between columns.
- A Group component that keeps its columns side by side on phones too.
- A Wrapper component that puts one background or border behind several sections, with even space between them.
- A Hero component that shows a large image behind text and buttons, in a fixed height or one that follows the image.
- A Text component that gives text the same font, size and line height in every email client.
- A Spacer component that adds vertical space of the same height in every email client.
- A Divider component that draws a line of the same length, color and alignment in every email client.
- An Image component that fits its column, keeps its size in classic Outlook and can fill the screen on phones.
- A Button component that keeps its size and color in every email client, with room around its text to tap on.
- A Table component that gives tables of data the same font, spacing and width in every email client.
- A Social component that links to social networks in a row or a list, with sharp icons the app serves itself.
- A Navbar component that shows links in a row and folds them behind a menu icon on phones where clients allow it.
- An Accordion component that shows only titles until a tap opens the text, and everything where clients can't fold it.
- A Carousel component that lets readers flip through images, and shows the first one where clients can't do that.
- A Raw component that lets other HTML through as it is, in the head, in the body or before the document starts.
- A Title component that names an email in browser tabs and for screen readers.
- A Preview component that sets the text inboxes show next to the subject.
- A Font component that loads a web font only in emails that use it, and never in classic Outlook.
- A Breakpoint component that sets the screen width below which columns stack.
- Default fonts and a default breakpoint for the whole app in its configuration, with those of MJML to start from.
- An Attributes component that sets defaults once, for all components, for one kind or for those with a class.
- A Style component that adds CSS to the head, or puts it on the elements it matches for clients without stylesheets.
- An Include component that loads MJML, CSS and HTML files into an email, so they can stay shared with other tools.
- Data for included files, so a shared footer can show a name or a link without becoming a Blade view.
- An HTML Attributes component that adds attributes to any element of the finished email by a CSS selector.
- Components that fit the space around them, so widths add up without setting them by hand.
- Emails that lay out in classic Outlook as in other clients, with its markup as compact as MJML makes it.
- Emails that adapt to phones by default, with room for components to add styles of their own for small screens.
- Emails written with MJML's own tags, such as `<mj-text>`, next to those with the `x-` prefix of Blade components.
- A command that converts an MJML file, or a folder of them, to Blade emails without overwriting existing ones.
- Converted emails that still load the files they shared, and pass on the variables in them.
- Converted emails whose placeholders become Blade variables, with a list of those to pass and of what isn't supported.
- A warning about any template code that a converted email would show as text, such as `{% if %}`, with its line.
- A list of what a conversion couldn't carry over, such as unknown components and attributes, with the line of each.
- A command that lists ready-made emails and copies one into the app, with its images, under a name of your choice.
- Themes that set the colors, font and default attributes of all emails in one place, with another one for any email.
- Ready-made emails that take the colors and font of the app's theme.
- Ready-made emails whose pictures also fit phones in clients that ignore style tags.
- Ready-made emails whose columns stay side by side and fit narrow windows in Gmail.
- A ready-made carousel whose thumbnails only show in clients where they can select an image.
- Ready-made emails whose links stay underlined in clients that leave out the underline of browsers.
- Ready-made emails whose logos and crossed-out prices stay readable in clients with a dark mode.
- A Basic template with a header, a banner, text and a row of icons, for almost any announcement.
- A Newsletter template with a few stories, each next to its picture, a large image and links to social networks.
- A Welcome template with a wide image, a greeting and a button, for the first email after signing up.
- An Appointment Alert template with the date of an appointment, and buttons to reschedule or cancel it.
- A Food Delivery template with the products, total and address of an order, and an offer for the next one.
- A Referral template with a large image, an offer with a code to share and a button.
- A Reactivation template with a large picture, a short message and three offers, to win back people who left.
- A Loyalty Reward template with a medal, a short thank-you and a code that stands out.
- A Ticket Presale template with the start of the sale, a button to buy tickets, the password and the sponsors.
- A Black Friday template with a large image, one big offer and a discount code, on a dark background.
- A Christmas template with holiday stories or recipes, each next to its picture, and a large image above and below.
- A Happy New Year template with a large picture and a short greeting, for the end of the year.
- A Card template with a single message and a button, on a picture that fills the middle of the card.
- A One Page template that introduces a company like a small website, with its features, work and a button to sign up.
- A Music News template that tells a longer story in parts, each with a large picture, and links to social networks.
- A Company Digest template with a round-up of articles, each with a picture and a summary, signed by its editor.
- A Tech Blog template with reviews that each have a picture, a topic and a button, above a list of quick reads.
- A Real Estate template with homes for sale on large pictures, each with its price and a few facts, and some tips.
- A Location Opening template with the address, hours and map of a new location, and buttons to sign up for a visit.
- An Art Exhibition template with the dates, place and hours of an exhibition, a large picture and a button for tickets.
- A Product Launch template with pictures of a new product in all of its colors and designs, and buttons to order it.
- A Product Carousel template with a product in several colors to flip through, an event and a free service.
- An Online Store template with a menu, a grid of products with prices and buttons, featured products and services.
- A Travel Deals template with trips by kind, each with a large picture, a lower price and a button, and services.
- An Article Digest template with one lead article and three smaller ones below it, each with a picture and a button.
- A guide for those who know MJML, with the same email in both and everything that works differently in Blade.
- Guidelines and a skill for AI assistants that use Laravel Boost, so they write emails with the right attributes.
- A README with a picture of the emails, a quick start and links to every component, template and guide.
- Credits for MJML and Juice, which the package is ported from, with their copyright notices in the license.
- An option to leave MJML's own tags alone, for apps where another package renders them.
- Emails written with loops, conditions, partials and layouts, laid out as if every component was written by hand.
- Emails that Mailables and notifications send like any other view, queued or previewed too, with nothing else to install.
- Emails without the spaces readers never see, so Gmail, which cuts off anything over 102 KB, shows more of them whole.
- Warnings about unknown attributes, misplaced components and tags that are left out, with the view and line to look at.

[Unreleased]: https://github.com/BJNSTNKVC/laravel-mjml/commits/master
