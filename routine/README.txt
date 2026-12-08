DAILY ROUTINE MODULE (Parent Mode + Child Mode), with My Children and Profile pages

How to run: put this folder in C:\laragon\www\routine and open http://localhost/routine

Folders
  index.php     page to choose Parent Mode or Child Mode (only for testing, a login page will replace it)
  includes/     functions.php (all the data functions), logo, header and footer files
  parent/       Parent Mode pages
  child/        Child Mode pages
  css/          one css file for each page (for example parent_home.css for parent/home.php),
                plus common.css, parent_layout.css and child_layout.css that every page uses
  js/           one javascript file for each page that needs it (customise.js, task.js ...)
  images/       photos of the children

Finished pages
  Parent: Home, Daily Routine, View Routine, Customize Routine, Add Activity,
          Change Requests, Progress Monitoring, My Children, Add/Edit Child, Profile
  Child:  Home, Task (countdown), Take a Break, Change Activity, Urgent Help, My Tasks, Rewards, You Did It

Not finished yet (the link is "#")
  M-CHAT-R card on parent/home.php, Report, Notifications, Support, bell icon.
  See the comments in includes/parent_header.php.

Login
  There is no login yet. resetData() in includes/functions.php starts with one parent (Mrs Lee)
  and one child (Lily). When the login is ready, getParent() should return the parent who logged in,
  and the children list should only show the children of that parent (each child has a parentId).

Database later
  Change the code inside the functions in includes/functions.php to use MySQL.
