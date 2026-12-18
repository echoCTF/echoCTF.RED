Add a shared network.

The form fields:
* `CIDR`: The IPv4 network, as a prefix (eg `10.0.0.0/8`) or a netmask (eg `172.16.0.0/255.240.0.0`)
* `Description`: Why the network is shared
* `Absorb`: Remove the existing networks covered by the new one

A network that is already covered by an existing one is refused. A network that covers existing ones is refused unless `Absorb` is checked.
