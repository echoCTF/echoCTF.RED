# The VPN database

## Two databases
1. The **central database** holds the platform data: players, targets, networks, findings and so on. It is the one the frontend and the backend work with.
2. Each VPN server has its own **local database**. It holds no platform data of its own, only the logic that runs on the VPN server.

## Why the VPN server has a database
The things that happen on a VPN server (a player connects, disconnects, or sends traffic to a target) are handled where they happen:

1. The OpenVPN scripts and `findingsd` talk to the local database.
2. The local database reaches the central data through **federated tables**. They look like normal tables, but every read and write is carried out on the central database.
3. **Procedures** handle connects and disconnects, a **trigger** turns matching traffic into findings and an **event** watches for the end of the competition.
4. `findingsd` is a **blackhole** table. The traffic written to it is never stored, it only fires the trigger.

## Two connections
The console application knows both databases:

1. `db` (`backend/config/db.php`) is where the data lives.
2. `dbVpn` (`backend/config/db-vpn.php`) is where the VPN objects are created.

A VPN migration uses both: it connects through `dbVpn` to create an object, and takes the settings of `db` to tell that object where the central data is.

Installations without a local VPN database still need `db-vpn.php`, which there only returns `null`.

## Why the VPN migrations are separate
1. They change a different database server, and every VPN server has to run them for itself.
2. Each VPN server keeps its own history of applied migrations, so servers can be updated at different times.
3. They have needs of their own (like the memcached port), which stay out of the main migrations.

## Order of changes
The federated tables mirror central tables, so the central database is migrated first and the VPN servers after it. A change to a central table that the VPN side uses needs a matching VPN migration.
