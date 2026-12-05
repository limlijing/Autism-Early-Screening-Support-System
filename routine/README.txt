DAILY ROUTINE MODULE (Parent Mode + Child Mode), with My Children and Profile pages

How to run: put this folder in C:\laragon\www\routine and open http://localhost/routine

Folders
  index.php          temporary page to choose Parent Mode or Child Mode (a login page will replace it)
  includes/          functions.php (all the data functions) + header/footer files
  parent/            Parent Mode pages
  child/             Child Mode pages
  assets/            css, js, uploads (pictures)

Pages that are finished
  Parent: Home, Daily Routine, View Routine, Customize Routine, Add/Edit Activity,
          Change Requests, Progress Monitoring, My Children (add/edit/remove/set active), Profile (info + password)
  Child:  Home, Task (countdown), Take a Break, Change Activity, Urgent Help, My Tasks, Rewards, You Did It

Still blank (href="#", other modules)
  M-CHAT-R card on parent/home.php, Report, Notifications, Support, bell icon  -> see the TODO comments in includes/parent_header.php

Things to connect later
  There is no login yet. reset_data() in includes/functions.php starts with one parent (Mrs Lee)
  and one child (Lily). When the login is ready, get_parent() should return the logged-in parent
  and the children list should only show that parent's children (children already store parent_id).

Database later: change the code inside the functions in includes/functions.php to use MySQL.
