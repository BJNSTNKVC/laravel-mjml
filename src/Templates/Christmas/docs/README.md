# Christmas

A festive layout for a few holiday stories or recipes, each next to its picture, with a large image above and below them.

| Desktop                                                | Phone                                              |
|--------------------------------------------------------|----------------------------------------------------|
| ![The Christmas template, desktop](images/desktop.png) | ![The Christmas template, phone](images/phone.png) |

## Usage

Copy it into the app under a name of your own, such as `holidays`:

```bash
php artisan mjml:template christmas holidays
```

See [Starting From a Template](../../../../docs/templates.md) for where the email and its images go.

## Contents

From top to bottom, each with a comment above it in the email:

| Part          | Description                                                                                                               |
|---------------|---------------------------------------------------------------------------------------------------------------------------|
| Header        | Logo of the sender above a menu with three links, from the [Navbar](../../../Components/Navbar/docs/README.md) component. |
| Large image   | A picture from edge to edge.                                                                                              |
| Title         | One line above the stories.                                                                                               |
| First story   | Picture on the left and a title, text and link on the right.                                                              |
| Second story  | The same with the picture on the right.                                                                                   |
| Third story   | The same as the first one.                                                                                                |
| Button        | Link to the rest of your stories.                                                                                         |
| Closing image | Another picture from edge to edge.                                                                                        |
| Footer        | The logo again, above icons from the [Social](../../../Components/Social/docs/README.md) component.                       |

For another story, copy the whole section of one and change its picture, text and link. The picture is on the right in
sections with `direction="rtl"`. On phones, every picture is above its story.

The head of the email has the font, the colors and sizes of texts, titles, menu links and the button, and the space
around pictures and stories, in `<mj-attributes>`, and the style of the links below the stories in `<mj-style>`. The
title for browser tabs and the text inboxes show next to the subject are in the head too.

There is no link to unsubscribe. Add one if you send the email to a mailing list, as many countries require it.

## Images

Replace these with your own. They are twice as large as they show, to look sharp on every screen:

| Image             | Size       | Description                                    |
|-------------------|------------|------------------------------------------------|
| `logo.png`        | 100 × 100  | In the header and the footer.                  |
| `village.png`     | 1200 × 860 | The large image. Its height can be anything.   |
| `gingerbread.png` | 480 × 600  | Next to the first story.                       |
| `ornament.png`    | 480 × 600  | Next to the second story.                      |
| `snowman.png`     | 480 × 600  | Next to the third story.                       |
| `stockings.png`   | 1200 × 520 | The closing image. Its height can be anything. |

The icons of the social networks come with the package, so there is nothing to replace.
