# Use the Chromium image of Selenium, which the browser tests run in
FROM selenium/standalone-chromium:4.52.0

# Switch to root so the font can be installed
USER root

# Install Liberation Sans, which CI draws Helvetica and Arial with. Text then
# takes up the same space in both places, and so do the emails around it
RUN apt-get update \
    && apt-get install -y --no-install-recommends fonts-liberation

# Switch back to the user the image runs Chromium as
USER ${SEL_UID}
