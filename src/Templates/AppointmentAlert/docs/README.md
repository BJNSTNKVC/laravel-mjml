# Appointment Alert

A reminder of an appointment, with its date and time in one place and buttons to reschedule or cancel it.

| Desktop                                                        | Phone                                                      |
|----------------------------------------------------------------|------------------------------------------------------------|
| ![The Appointment Alert template, desktop](images/desktop.png) | ![The Appointment Alert template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `reminder`:

```bash
php artisan mjml:template appointment-alert reminder
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part                       | Description                                                                              |
|----------------------------|------------------------------------------------------------------------------------------|
| Link to the online version | For readers whose inbox doesn't show the email well. Remove it if there is no such page. |
| Calendar                   | Image with the rounded top of the panel below it.                                        |
| Appointment                | Title, text, the date, time and duration, and a note in a box of its own.                |
| Buttons                    | One to reschedule and one to cancel. On phones, they are below each other.               |
| Footer                     | Name of the sender.                                                                      |

The head of the email has the font, the text styles and the shape of the buttons in `<mj-attributes>`, and the rounded
corners of the note in `<mj-style>`. The title for browser tabs is in the head too, and so is the text inboxes show next
to the subject. That text has the date and time as well, so change them in both places.

## Images

Replace this with your own. It is twice as large as it shows, to look sharp on every screen:

| Image          | Size       | Description                                        |
|----------------|------------|----------------------------------------------------|
| `calendar.png` | 1200 × 320 | Above the appointment. Its height can be anything. |

The panel around the appointment starts in this image, in the same color as the sections below it, `#f3f6fa`. If you
change that color, change it in the image too. Around the panel, the image is transparent.
