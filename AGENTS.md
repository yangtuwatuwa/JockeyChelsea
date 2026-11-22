# AGENTS.md

# LIBRA - Project Development Instructions

## 1. Project Overview

LIBRA is a simple school library management web application built using PHP Native, MySQL, HTML, CSS, and Vanilla JavaScript.

The application is designed for a Grade XII PPLG school project. It manages library books, members, borrowing, returning, borrowing history, fines, and reports.

This project prioritizes:
- Functional features
- Simple and understandable code
- Modular file organization
- Basic object-oriented programming
- Database consistency
- User-friendly interface
- Maintainability by students

This is a school project, NOT an enterprise application.

---

## 2. Technology Stack

Use the following technologies:

- PHP 8+
- MySQL or MariaDB
- PDO
- HTML5
- CSS3
- Vanilla JavaScript
- Bootstrap 5

Do not introduce additional frameworks unless explicitly requested.

Avoid unnecessary dependencies.

---

## 3. Architecture and Code Organization

Keep the project modular and organized.

Responsibilities should be separated into:

- Configuration and database connection
- Authentication and authorization
- Shared functions
- PHP classes for application logic
- Page files for UI and request handling
- CSS and JavaScript assets
- SQL database files

Use simple OOP where appropriate.

Classes should handle related operations and logic, while page files should handle request flow and presentation.

Do not place the entire application inside a single PHP file.

Do not create unnecessary layers of abstraction.

Avoid:
- Complex MVC implementations
- Repository Pattern
- Service layers for every feature
- Dependency injection containers
- Microservices
- Enterprise architecture
- Excessive class inheritance
- Unnecessary interfaces
- Classes that exist only to wrap a single trivial function

Prefer straightforward code that another Grade XII PPLG student can understand and explain.

---

## 4. Coding Conventions

### PHP

- Use clear and descriptive variable names.
- Use `snake_case` for database columns.
- Use `camelCase` for PHP methods and variables.
- Use `PascalCase` for class names.
- Keep functions focused on a single responsibility.
- Avoid unnecessarily long functions.
- Use comments to explain important logic, not obvious statements.
- Avoid duplicated logic when it can reasonably be reused.
- Keep indentation consistent.

### Database

- Use PDO.
- Always use prepared statements for user input.
- Use primary keys and foreign keys appropriately.
- Choose appropriate data types.
- Prevent duplicate records where necessary.
- Maintain referential integrity.
- Do not store passwords in plaintext.
- Avoid unnecessary database tables.

### HTML and UI

- Keep HTML readable.
- Reuse shared layout components such as headers, navigation, sidebars, and footers.
- Keep the interface responsive.
- Use consistent spacing, colors, and typography.
- Ensure forms have appropriate labels.
- Provide feedback for successful and failed actions.

### JavaScript

- Use Vanilla JavaScript.
- Keep JavaScript files separated from PHP pages where practical.
- Avoid unnecessary JavaScript libraries.
- Validate user interactions, but never rely on client-side validation alone.

---

## 5. Authentication and Security Rules

These rules are mandatory.

### Passwords

- Use `password_hash()` when storing passwords.
- Use `password_verify()` when verifying passwords.
- Never store plaintext passwords.
- Never expose password hashes unnecessarily.
- Never hardcode real credentials.

### Sessions

- Use PHP Sessions for authentication.
- Regenerate session IDs after successful login.
- Destroy sessions properly during logout.
- Validate authentication before accessing protected pages.

### Authorization

- Check user roles on the server side.
- Admin pages must only be accessible to authorized admins.
- Members must not access admin functionality.
- Members must only access their own borrowing history and personal information.

### Database Security

- Use PDO Prepared Statements.
- Never directly concatenate untrusted input into SQL queries.
- Validate all incoming data on the server.
- Escape output using `htmlspecialchars()` when rendering user-controlled content.

### CSRF

- Use CSRF tokens for forms that modify data.
- Verify the token before processing requests.

Do not weaken security to make a feature easier to implement.

---

## 6. Database and Transaction Rules

Maintain consistent data between books, loans, loan details, and returns.

### Borrowing

Before processing a borrowing transaction:

- Verify the member exists.
- Verify the member is active.
- Verify the requested books exist.
- Verify sufficient available stock.
- Verify the member has not exceeded the borrowing limit.

When borrowing multiple books:

- Process the operation consistently.
- Use database transactions when multiple database changes are involved.
- Commit only when all operations succeed.
- Roll back when an operation fails.

### Returning

When processing a return:

- Verify the borrowing record exists.
- Verify it has not already been returned.
- Record the actual return date.
- Update borrowing status.
- Update book stock correctly.
- Calculate overdue fines when necessary.
- Prevent books from being returned multiple times through duplicate requests.

### Stock

- Stock must never become negative.
- Borrowing must reduce available stock.
- Returning must increase available stock appropriately.
- Lost books must not be treated as normally returned books.
- Avoid updating stock multiple times for the same transaction.

Do not sacrifice database consistency for convenience.

---

## 7. Project Scope Boundaries

This project must remain a manageable school assignment.

Do not introduce the following unless explicitly requested:

- Microservices
- Redis
- Message queues
- Elasticsearch
- Payment gateways
- OAuth integrations
- Multi-tenant architecture
- Kubernetes
- Complex Docker orchestration
- CI/CD pipelines
- Enterprise RBAC
- Event-driven architecture
- Repository Pattern
- Excessive design patterns
- Artificial abstraction layers
- AI features
- Real-time WebSocket systems

Do not add features that are unrelated to the original requirements.

If a feature is not required, do not implement it just because it seems interesting.

When uncertain, choose the simplest reasonable implementation.

---

## 8. Development Workflow

Work incrementally.

Before implementing a feature:

1. Inspect the existing project structure.
2. Read relevant files.
3. Understand the existing database structure.
4. Identify which files need modification.
5. Avoid rewriting unrelated parts of the application.
6. Implement the smallest reasonable solution.
7. Test the feature.
8. Check for regressions.

Do not blindly overwrite existing files.

Do not regenerate the entire project when only a small change is required.

Preserve existing working features unless the requested change requires modifying them.

---

## 9. Testing Requirements

A feature is not considered complete merely because its page loads.

Verify:

- The expected functionality works.
- Database operations succeed.
- Input validation works.
- Error handling works.
- Role restrictions work.
- No obvious PHP errors exist.
- No SQL errors are exposed to users.
- Existing functionality has not been broken.

For database-changing features, test both successful and failed scenarios.

For borrowing and returning, verify stock consistency.

Do not claim that a feature has been tested if it has not actually been tested.

If testing cannot be performed, clearly state what remains unverified.

---

## 10. Error Handling

- Handle expected errors gracefully.
- Display understandable messages to users.
- Do not expose raw SQL queries.
- Do not expose passwords, secret keys, or sensitive configuration.
- Log useful debugging information during development when appropriate.
- Avoid suppressing errors without fixing the underlying problem.

---

## 11. File and Configuration Boundaries

Before creating, modifying, or deleting files:

- Inspect the existing structure.
- Follow the project's existing conventions.
- Keep files within their appropriate directories.
- Avoid creating unnecessary files.
- Do not delete files unless their removal is necessary.

Never expose or commit:

- Database credentials
- Passwords
- API keys
- Private tokens
- Secret configuration files

Do not perform destructive database operations without explicit confirmation.

Never drop, truncate, or reset an existing database simply to make a feature work.

---

## 12. UI/UX Guidelines

The application should look modern but remain appropriate for a school project.

Use:

- Clean layouts
- Readable typography
- Consistent colors
- Clear buttons
- Simple cards
- Responsive tables
- Proper form spacing
- Useful empty states
- Success and error feedback

Avoid:

- Excessive animations
- Overcomplicated dashboards
- Decorative elements that reduce readability
- Unnecessary charts
- UI elements that do not provide functionality

Prioritize human readability and ease of use.

---

## 13. AI Agent Behavior

When working on this project:

- Read this file before starting work.
- Follow the existing project structure.
- Respect the project's scope.
- Do not overengineer.
- Do not invent requirements.
- Do not make unnecessary changes.
- Do not implement placeholder functionality and present it as complete.
- Do not leave buttons that do nothing.
- Do not silently ignore errors.
- Explain important implementation decisions briefly.
- Prefer maintainable and understandable code.
- Ask for clarification only when an ambiguity materially affects the implementation.

When making changes, summarize:

1. What was changed.
2. Which files were affected.
3. What functionality was added or fixed.
4. What tests were performed.
5. Any remaining issues.

---

## 14. Definition of Done

A task is considered complete when:

- The requested functionality is implemented.
- The implementation follows the existing project structure.
- The code is understandable.
- Basic validation is implemented.
- Security requirements are respected.
- Database consistency is maintained.
- Relevant testing has been performed.
- Existing functionality is not unintentionally broken.
- No unnecessary architecture or features have been introduced.

Remember:

LIBRA is a school project.

Build a working, clean, modular application with appropriate security and understandable code.

Do not turn a simple school library application into an enterprise software platform.