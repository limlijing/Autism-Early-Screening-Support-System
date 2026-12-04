MODULE 3 - DAILY ROUTINE MANAGEMENT (Parent Mode + Child Mode)

How to run: put this folder in C:\laragon\www\routine and open http://localhost/routine

Folders
  index.php          temporary page to choose Parent Mode or Child Mode (login from Module 1 will replace it)
  includes/          functions.php (all our data functions) + header/footer files
  parent/            Parent Mode pages
  child/             Child Mode pages
  assets/            css, js, uploads (activity pictures)

Things to connect when the other modules are ready
  Module 1 (Li Jing)  - login session, parent and child profile.
                        In includes/functions.php, reset_data() uses a temporary parent (Mrs Lee) and child (Lily).
                        Replace get_parent() and get_child() with the logged-in parent and the selected child.
                        Sidebar links "My Children" and "Profile", and the Home card "Children Profile".
  Module 2 (Farah)    - M-CHAT-R screening card on parent/home.php, and the Notifications link/bell.
  Module 4 (Sufiyah)  - Report link in the sidebar of includes/parent_header.php.
  Every link that waits for another module is written as href="#" with a TODO comment.

Database later: change the code inside the functions in includes/functions.php to use MySQL.
Tables from our proposal: daily routine, routine activity, activity progress, activity request, reward.
