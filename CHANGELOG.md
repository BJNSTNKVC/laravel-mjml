# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- [Versioning guide](docs/versioning.md), which lists what apps can rely on until version 2.

## [1.0.0] - 2027-01-01

### Added

- Every component of MJML 5.4 as a Blade component, with the same tags, attributes and defaults.
- 25 ready-made templates, and the `mjml:template` command, which copies one into an app.
- `mjml:convert` command, which turns MJML files into Blade emails.
- Themes, which set the colors, font and default attributes of all emails in one place.
- Warnings about unknown attributes and misplaced components, with the view and line to look at.
- `<mj-include>` component, which shares MJML, CSS and HTML files between emails.
- Guidelines and a skill for AI assistants that use Laravel Boost.

[Unreleased]: https://github.com/BJNSTNKVC/laravel-mjml/compare/1.0.0...HEAD
[1.0.0]: https://github.com/BJNSTNKVC/laravel-mjml/releases/tag/1.0.0
