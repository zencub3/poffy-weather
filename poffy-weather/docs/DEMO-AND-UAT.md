# Live demonstration and user acceptance

## Five-minute demonstration

1. Run `composer setup`, import the archive with `php artisan weather:sync`, then
   `composer dev`. Open the APP_URL configured in `.env` (this clone uses port 8002).
2. Show the five supplied cat portraits and the perfect-score requirement for Aaron Clerf.
3. Choose Aparri and start a Mixed game. Explain the seven archive / three latest split.
4. Show a dated historical measurement. Select an answer and demonstrate progress.
5. Reach Part 2. Point out the Asia/Manila timestamp and the local safety decision.
6. Finish. Compare accuracy, randomized raw points and normalized closeness score.
7. Show the earned cat, explanations, source links and three dated local fun facts.
8. Replay to demonstrate refreshed current data and preference for unseen templates.
9. Return home, choose a locality and select Current Weather. Show the local
   Open-Meteo timestamp on the first of ten safety scenarios. Show an answer
   explanation and its official guidance link in the results.

Before presenting, check network access to Open-Meteo. A provider outage produces
a retry message; do not substitute fictional live data for the demonstration.

## User acceptance script — requires real participants

Record device/browser, date, task outcome, accessibility needs and feedback. Do not
collect unnecessary personal information. Invite the intended student/user group to:

- Choose a locality without assistance and explain the source of its weather data.
- Complete a round using touch and another using keyboard navigation.
- Distinguish accuracy, earned points and closeness score in their own words.
- Identify which cat is rarest and find a fun fact's measurement, date and source.
- Recover from a network failure and resume without losing their saved answers.
- Test small-phone portrait/landscape, large text, screen reader and reduced motion.

Acceptance: no blocked primary task, no horizontal clipping, readable choices and
visible focus, understandable grading, and no confusion with an official warning.
Record findings and resolve them before marking UAT complete. Automated tests and
HTTP smoke checks do not substitute for this participant session.
