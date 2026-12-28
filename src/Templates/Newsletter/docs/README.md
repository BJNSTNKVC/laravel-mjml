# Newsletter

A simple layout for regular updates, with a few stories that are quick to scan, each next to its picture.

| Desktop                                                 | Phone                                               |
|---------------------------------------------------------|-----------------------------------------------------|
| ![The Newsletter template, desktop](images/desktop.png) | ![The Newsletter template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `updates`:

```bash
php artisan mjml:template newsletter updates
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part            | Description                                                                                            |
|-----------------|--------------------------------------------------------------------------------------------------------|
| Header          | Logo of the sender.                                                                                    |
| Introduction    | One line about this edition.                                                                           |
| First story     | Picture on the left and a title with text on the right. On phones, the picture is on top.              |
| Large image     | Title above a wide image, for the main news.                                                           |
| Second story    | The same as the first one, on another background.                                                      |
| Social networks | Icons that link to your pages, from the [Social](../../../Components/Social/docs/README.md) component. |

For another story, copy the whole section of one and change its picture and text.

The head of the email has the font, the colors of texts and titles, and the lines below the header and the
introduction, in `<mj-attributes>`. The title for browser tabs and the text inboxes show next to the subject are in the
head too.

There is no link to unsubscribe. Add one if you send the email to a mailing list, as many countries require it.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image            | Size       | Description                                  |
|------------------|------------|----------------------------------------------|
| `logo.png`       | 100 × 100  | In the header.                               |
| `lighthouse.png` | 200 × 200  | Next to the first story.                     |
| `coast.png`      | 1100 × 620 | The large image. Its height can be anything. |
| `sailboat.png`   | 200 × 200  | Next to the second story.                    |

The icons of the social networks come with the package, so there is nothing to replace.
