Networks and IP addresses that are exempt from the `vpn_ip_limit` (maximum number of players connected to the VPN from the same remote IP address) sysconfig key.

If the remote (public) IP address of a connecting player matches any of the entries below the limit is not enforced for that connection.

The fields are:
* `Network`: A single IP address (eg `203.0.113.10`), an IP with prefix length (eg `203.0.113.0/24`) or an IP with netmask (eg `203.0.113.0/255.255.255.0`)
* `Description`: Notes on why this network is exempt (eg `Campus NAT`)
* `Ends At`: When the entry stops exempting the network (eg `2027-06-30 23:59:59`). Empty means the entry never expires
* `License product`: A product with the `days` metadata. When `Ends At` is empty it is set to today plus that many days. Not stored

**NOTE**: Entries are always displayed in dotted notation.

Searching:
* `IP`: A CIDR (eg `10.0.0.0/8` or `10.0.0.0/255.0.0.0`) lists the entries within that network, a single IP address (eg `192.168.1.77`) lists the entries that cover it (is it whitelisted), anything else matches part of the address
* `Netmask`: A prefix length (eg `24` or `/24`) or a netmask (eg `255.255.255.0`) lists the entries with that exact mask, anything else matches part of the netmask
