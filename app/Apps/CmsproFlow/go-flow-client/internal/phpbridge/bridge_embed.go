// internal/phpbridge/bridge_embed.go
package phpbridge

import _ "embed"

// BridgeScript 嵌入的 bridge.php 脚本内容
//
//go:embed bridge.php
var BridgeScript string
