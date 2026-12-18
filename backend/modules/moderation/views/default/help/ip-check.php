Looks up which players used an IP address or an IPv4 network.

Enter a single IP (eg `192.0.2.1`) or an IPv4 CIDR (eg `192.0.2.0/24`) and press `Check IP`.

The results show two grids:
* `Last-seen matches`: Players whose signup or signin IP matches
* `Vpn matches`: VPN history entries whose remote address matches

A single IP is matched as a partial text match, so `192.0.2.1` also matches `192.0.2.10`. A CIDR is matched as a network. Each grid has its own sorting and paging and keeps the filters of its original page.
