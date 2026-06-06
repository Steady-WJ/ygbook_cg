package config

type DatabaseConfig struct {
	Type     string `json:"type"`
	Host     string `json:"host"`
	Port     string `json:"port"`
	Name     string `json:"name"`
	User     string `json:"user"`
	Password string `json:"password"`
	Prefix   string `json:"prefix"`
}

type RedisConfig struct {
	Host     string `json:"host"`
	Port     string `json:"port"`
	Password string `json:"password"`
	Enable   bool   `json:"enable"`
}

type ScraperConfig struct {
	PickRetry       int      `json:"pick_retry"`
	PickMinLength   int      `json:"pick_min_length"`
	PickBadKeywords []string `json:"pick_bad_keywords"`
	RepickSigns     []string `json:"repick_signs"`
}

type Config struct {
	Database DatabaseConfig `json:"database"`
	Redis    RedisConfig    `json:"redis"`
	Scraper  ScraperConfig  `json:"scraper"`
}

var GlobalConfig = Config{
	Database: DatabaseConfig{
		Type:     "mysql",
		Host:     "localhost",
		Port:     "3306",
		Name:     "ygbook",
		User:     "root",
		Password: "root",
		Prefix:   "yg_",
	},
	Redis: RedisConfig{
		Host:     "127.0.0.1",
		Port:     "6379",
		Password: "",
		Enable:   false,
	},
	Scraper: ScraperConfig{
		PickRetry:     3,
		PickMinLength: 150,
		PickBadKeywords: []string{
			"cloudflare", "ddos", "503 service", "403 forbidden",
			"access denied", "checking your browser", "security challenge",
			"verification required", "验证码", "机器人", "频繁", "防盗链",
		},
		RepickSigns: []string{
			"正在手打中", "转码失败", "Content-Type",
		},
	},
}
