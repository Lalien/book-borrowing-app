# Vue 3 + TypeScript + Vite

This template should help get you started developing with Vue 3 and TypeScript in Vite. The template uses Vue 3 `<script setup>` SFCs, check out the [script setup docs](https://v3.vuejs.org/api/sfc-script-setup.html#sfc-script-setup) to learn more.

Learn more about the recommended Project Setup and IDE Support in the [Vue Docs TypeScript Guide](https://vuejs.org/guide/typescript/overview.html#project-setup).

Student details show contact information, enrolled classes, and borrowing history. Deleting a student requires their exact name; their enrollments are removed and their loans are retained without a student identity. Outstanding loans remain outstanding. The root `npm run build` runs `php artisan migrate --force` in `api` before creating the API symlink. Rolling back that migration requires resolving any anonymized loans first.

Select Students on the dashboard to search all students by name, including students who are no longer assigned to a class. Select a student to open their profile.

Search the Books list by title. Select a book to see its current loan status and loan history, including students and borrowing, due, and return dates. Active borrowers have a green checkmark button to mark the book returned. Book details can be edited; books with loan history cannot be deleted. Loans belonging to deleted students remain visible without their identity.
