# Features

Filmlog has six main areas: **Heute Abend**, **Suche**, **Listen**, **Kinocharts**, **Tagebuch** and **Rückblick**. On larger screens all of them are in the top bar, with the settings behind the gear icon. On phones the bottom bar holds five of them; **Kinocharts**, **Einstellungen** and **Abmelden** are in the **Menü** at the top right.

On an iPhone or iPad, open Filmlog in Safari and choose **Share > Add to Home Screen** to get it as an app icon. iOS keeps the icon from the moment it was added, so after an icon change remove the old one and add it again.

## Status at a glance

Every film carries one of three states. They appear as a coloured banner on the film page and as a coloured dot in search results, lists, the diary and the charts.

| Colour | State | Meaning |
|---|---|---|
| 🟢 green | Gesehen | You have seen it. The banner shows the last date and your latest rating. |
| 🟡 amber | Watchlist | Not seen yet, but on your watchlist. |
| 🔴 red | Nie gesehen | Never seen and not on the watchlist. |

"Seen" wins over "watchlist", so a film you already watched never looks like an open item.

On the film page the banner of a seen film can be expanded. It lists every viewing with date, rating, companions, note and source (manual, Trakt or Plex), and each viewing can be edited or deleted right there.

## Confirmations

After saving or deleting, a short message such as "Sichtung gespeichert." appears at the top of the screen and disappears by itself after four seconds. It never blocks taps. Errors stay next to the field or action they belong to, with one exception: if an action never reaches Filmlog (no network) or fails on the server, the same spot shows a red message for eight seconds. What you typed stays in the form, so you can simply try again.

## Loading states

- Buttons react to a tap right away. If the answer takes longer than a moment, their label changes, for example to "Wird gespeichert …", and forms cannot be sent twice.
- While a search or filter is running, the old results are dimmed instead of disappearing.
- Posters fade in once they are loaded (not with reduced motion enabled on the device).
- If TMDB is unreachable, search and film page offer **Noch einmal versuchen**.
- Work in the background updates the page by itself: cinema charts, Trakt import (with upload percentage), Plex sync and missing streaming info in "Heute Abend". If a Plex sync takes longer than two minutes, the settings say so and stop waiting; the sync itself carries on.

## Search (Suche)

Type at least two characters. Results come live from TMDB in German, each with its status dot. Every result has a **+** button to put the film on any list without opening it.

## Film page

- Poster, original title, tagline, runtime, German age rating (FSK), TMDB rating, genres, director and cast
- **Trailer auf YouTube**: German trailer if available, otherwise English
- **Für dich**: which of your streaming subscriptions carries the film and whether it is on your Plex server
- **Streamt bei**: all flat rate, free and ad supported offers in Germany; your subscriptions are highlighted
- **Mit Plex abgleichen**: syncs the Plex library right away instead of waiting for the night
- **Collection**: if the film belongs to a series (for example Jurassic Park), all parts with year and status, the current part highlighted
- **Gesehen / Wieder gesehen** opens the viewing dialog, **Zur Liste** manages list membership; on phones both stay fixed above the bottom bar

### Viewing dialog

Date (defaults to today, never in the future), rating from 1 to 10 (optional), companions (multiple choice, none means alone) and a one line note of up to 280 characters. A viewing logged for today gets the current time; a past date is stored at 20:00 local time.

If the film is still on the watchlist after saving, Filmlog asks whether to remove it.

## Lists (Listen)

The watchlist always comes first, followed by your own lists. Own lists can be created, renamed, reordered by drag and drop and deleted. Deleting a list never deletes films or viewings.

Inside a list:

- Drag and drop changes the rank. The watchlist rank decides what "Heute Abend" suggests first.
- Combinable filters, kept in the URL: own rating ≥ X, TMDB rating ≥ X (only films with at least 500 votes), genre, decade, maximum runtime and maximum age rating. Genres and decades only offer values that occur in the list. While a filter is active, sorting is disabled.

## Tonight (Heute Abend)

The start page answers "what do we watch tonight?" with three suggestions right at the top. The line above them sums up the current choices, for example "Watchlist · Mit Familie · unter 130 Min."; anything set to "egal" is left out. **Ändern** unfolds the choices, the suggestions update with every tap, and **Vorschläge ansehen** folds them away again:

1. **Woher?** Watchlist (default) or the Plex library
2. **Bei welchem Abo?** (watchlist only) limit to films on selected streaming subscriptions
3. **Mit wem?** alone or with companions; the strictest age limit of the chosen companions applies
4. **Wie viel Zeit?** under 100 minutes, under 130 minutes or any
5. **Worauf hast du Lust?** a mood that maps to TMDB genres (configurable)

Seen films are never suggested. Order follows the watchlist rank, then the TMDB rating, with a little randomness so the same three do not show up every evening. **Andere Vorschläge** hides the shown films and draws again; when everything has been shown it starts over. With an age or time limit set, films without a known rating or runtime are left out.

**Läuft gerade** logs a viewing for now (once, even after a double tap), including the chosen companions, opens the rating dialog and afterwards offers to remove the film from the watchlist. All choices are kept in the URL, so a favourite combination can be bookmarked.

## Diary (Tagebuch)

All viewings, newest first, grouped by month in local time. Repeat viewings are marked ("2. Sichtung"), imports show their source. Viewings can be edited and deleted inline; older entries load on demand.

Filters at the top: all, first viewings, repeat viewings, or exactly the 2nd, 3rd … viewing. They only appear once there are repeat viewings and are kept in the URL.

## Cinema charts (Kinocharts)

See [Cinema charts](Cinema-Charts.md).

## Review (Rückblick)

Pick a year and optionally a month.

### Year in review (Jahresrückblick)

Shown at the top while a whole year is selected; picking a month goes straight to the statistics.

- A ticket with your top posters, plus viewings, films, days with a film and hours
- Viewings per month and per weekday with your strongest month and day. Two winners are both named, with three or more none is
- Longest streak of consecutive days with a film, and the first viewing of the year
- First viewings and rewatches (compared with your whole diary), films released in that year and the oldest film
- Five films: most watched first, then by your latest rating
- Films you have never rated, each with a link to add the rating
- Average and distribution of your ratings, if there are any

### Statistics and film list

- Number of viewings, number of distinct films, hours watched and average rating
- Top genres and favourite directors (by count and by average rating from two rated films)
- **Gegen den Strom**: where your latest rating differs most from TMDB (films with at least 500 votes)
- **Gesehene Filme**: every film of the year or month as a poster, last seen first, with date, latest rating and number of viewings; 24 at a time

Counting is per viewing: a film watched twice counts twice for viewings, hours, genres and directors, but once for films.

### Gaps (Lücken)

A page of its own at `/luecken`, linked at the end of the review: collections where you have seen some, but not all released parts, with the missing ones. It covers your whole diary and does not depend on the selected year.

## Settings (Einstellungen)

- **Begleitungen**: companions with an optional maximum age rating, sortable by drag and drop
- **Streaming-Abos**: your subscriptions, chosen from the most important providers in Germany
- **Plex**: webhook address, which Plex accounts write to the diary, library status and manual sync, see [Plex](Plex.md)
- **Sicherheit**: passkeys and authenticator app, see [Security](Security.md)
- **Daten**: the [Trakt import](Trakt-Import.md)
